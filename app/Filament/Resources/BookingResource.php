<?php

namespace App\Filament\Resources;

use App\Actions\TransitionBooking;
use App\Enums\ApprovalDecision;
use App\Enums\BookingStatus;
use App\Exceptions\BookingRejected;
use App\Filament\Concerns\RoleAccess;
use App\Filament\Concerns\ScopesToManagedUnit;
use App\Filament\Resources\BookingResource\Pages;
use App\Models\Approval;
use App\Models\Booking;
use App\Models\User;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/**
 * Peminjaman di panel pengelola. Pengajuan dibuat peminjam di situs publik; di sini pengelola
 * menyetujui/menolak, mencatat serah-terima & pengembalian, atau membatalkan. Semua aturan
 * (wewenang, urutan tingkat, transisi, keterlambatan, sanksi) ditegakkan trigger database.
 */
class BookingResource extends Resource
{
    use RoleAccess;
    use ScopesToManagedUnit;

    protected static ?string $model = Booking::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Peminjaman';

    protected static ?string $modelLabel = 'Peminjaman';

    protected static ?string $pluralModelLabel = 'Peminjaman';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'code';

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin', 'pimpinan', 'tu', 'laboran'];

    /** @var array<int, string> */
    protected static array $manageRoles = [];

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['user', 'unit', 'items.room', 'items.asset', 'items.assetStock', 'approvals', 'handover']);
        $user = auth()->user();

        return $user && $user->role->isUnitManager() ? $query->whereIn('unit_id', $user->managedUnitIds()) : $query;
    }

    /** Persetujuan yang menunggu dan boleh diputuskan pengguna ini. */
    public static function pendingApprovalFor(Booking $booking, ?User $user = null): ?Approval
    {
        $user ??= auth()->user();
        $approval = $booking->approvals->firstWhere('decision', ApprovalDecision::Menunggu);

        if (! $approval || ! in_array($booking->status, [BookingStatus::Diajukan, BookingStatus::Disetujui1], true)) {
            return null;
        }
        if ($approval->level === 2 && $booking->approvals->firstWhere('level', 1)?->decision !== ApprovalDecision::Disetujui) {
            return null;
        }

        return match (true) {
            $user->role->value === 'superadmin' => $approval,
            $approval->level === 1 && in_array($booking->unit_id, $user->managedUnitIds(), true) => $approval,
            $approval->level === 2 && $user->role->value === 'pimpinan' => $approval,
            default => null,
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // Layar < md (HP): kegiatan, waktu, dan status; kode & ruang/alat muncul di tablet/desktop.
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable()->fontFamily('mono')->size('sm')->visibleFrom('md'),
                Tables\Columns\TextColumn::make('purpose')->label('Kegiatan')->searchable()->wrap()
                    ->description(fn (Booking $record) => $record->user->name.($record->organization ? ' · '.$record->organization : '')),
                Tables\Columns\TextColumn::make('period')->label('Waktu')->formatStateUsing(fn (Booking $record) => $record->periodLabel())->wrap(),
                Tables\Columns\TextColumn::make('items_summary')->label('Ruang / alat')->state(fn (Booking $record) => $record->itemsSummary())->wrap()->visibleFrom('md'),
                Tables\Columns\TextColumn::make('unit.name')->label('Unit')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (BookingStatus $state) => $state->label())->color(fn (BookingStatus $state) => $state->color()),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(BookingStatus::options())->multiple(),
                Tables\Filters\SelectFilter::make('unit')->label('Unit')->relationship('unit', 'name'),
                Tables\Filters\Filter::make('date')->label('Tanggal')
                    ->form([Forms\Components\DatePicker::make('date')->label('Tanggal pemakaian')])
                    ->query(fn (Builder $query, array $data) => $query->when($data['date'] ?? null,
                        fn ($q, $date) => $q->whereRaw("period && fn_wib_range(CAST(? AS date), '00:00', '23:59')", [$date]))),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\ActionGroup::make(self::recordActions()),
            ]);
    }

    /**
     * Aksi pengelola untuk satu peminjaman — dipakai sebagai aksi tabel dan header halaman detail.
     *
     * @return array<int, array{name: string, label: string, icon: string, color: string, visible: \Closure, form: array<int, mixed>, confirm?: bool, success?: string, run?: \Closure, url?: \Closure}>
     */
    public static function actionDefinitions(): array
    {
        $checklist = ['kebersihan' => 'Ruang/alat bersih', 'kelengkapan' => 'Kelengkapan sesuai', 'berfungsi' => 'Berfungsi baik'];
        $photoDisk = config('filesystems.default');
        $manager = fn () => auth()->user()->role->value !== 'pimpinan';

        return [
            [
                'name' => 'approve', 'label' => 'Setujui', 'icon' => 'heroicon-m-check-circle', 'color' => 'success',
                'visible' => fn (Booking $record) => self::pendingApprovalFor($record) !== null,
                'form' => [Forms\Components\Textarea::make('note')->label('Catatan (opsional)')],
                'success' => 'Peminjaman disetujui.',
                'run' => fn (Booking $record, array $data) => app(TransitionBooking::class)->decide(self::pendingApprovalFor($record), ApprovalDecision::Disetujui, $data['note'] ?? null),
            ],
            [
                'name' => 'reject', 'label' => 'Tolak', 'icon' => 'heroicon-m-x-circle', 'color' => 'danger',
                'visible' => fn (Booking $record) => self::pendingApprovalFor($record) !== null,
                'form' => [Forms\Components\Textarea::make('note')->label('Alasan penolakan')->required()],
                'success' => 'Peminjaman ditolak; slot dilepas dan antrean dinaikkan.',
                'run' => fn (Booking $record, array $data) => app(TransitionBooking::class)->decide(self::pendingApprovalFor($record), ApprovalDecision::Ditolak, $data['note']),
            ],
            [
                'name' => 'checkOut', 'label' => 'Serah-terima', 'icon' => 'heroicon-m-arrow-up-tray', 'color' => 'primary',
                'visible' => fn (Booking $record) => $record->status === BookingStatus::Disetujui && $manager(),
                'form' => [
                    Forms\Components\CheckboxList::make('condition')->label('Kondisi saat diserahkan')->options($checklist)->default(array_keys($checklist)),
                    Forms\Components\Textarea::make('notes')->label('Catatan'),
                    Forms\Components\FileUpload::make('photo')->label('Foto kondisi')->image()->disk($photoDisk)->directory('serah-terima'),
                ],
                'success' => 'Serah-terima dicatat. Status: sedang dipinjam.',
                'run' => fn (Booking $record, array $data) => app(TransitionBooking::class)->checkOut($record, array_fill_keys($data['condition'] ?? [], true), $data['notes'] ?? null, $data['photo'] ?? null),
            ],
            [
                'name' => 'checkIn', 'label' => 'Pengembalian', 'icon' => 'heroicon-m-arrow-down-tray', 'color' => 'warning',
                'visible' => fn (Booking $record) => in_array($record->status, [BookingStatus::Dipinjam, BookingStatus::Terlambat], true) && $manager(),
                'form' => [
                    Forms\Components\CheckboxList::make('condition')->label('Kondisi saat dikembalikan')->options($checklist)->default(array_keys($checklist)),
                    Forms\Components\Toggle::make('damaged')->label('Ada kerusakan')->live(),
                    Forms\Components\Textarea::make('damage_note')->label('Rincian kerusakan')
                        ->visible(fn (Forms\Get $get) => $get('damaged'))->required(fn (Forms\Get $get) => $get('damaged')),
                    Forms\Components\Textarea::make('notes')->label('Catatan'),
                    Forms\Components\FileUpload::make('photo')->label('Foto kondisi')->image()->disk($photoDisk)->directory('serah-terima'),
                ],
                'success' => 'Pengembalian dicatat. Keterlambatan & sanksi dihitung otomatis.',
                'run' => fn (Booking $record, array $data) => app(TransitionBooking::class)->checkIn(
                    $record->handover, array_fill_keys($data['condition'] ?? [], true), (bool) ($data['damaged'] ?? false),
                    $data['damage_note'] ?? null, $data['notes'] ?? null, $data['photo'] ?? null,
                ),
            ],
            [
                'name' => 'cancel', 'label' => 'Batalkan', 'icon' => 'heroicon-m-no-symbol', 'color' => 'gray', 'confirm' => true,
                'visible' => fn (Booking $record) => $record->status->isCancellable() && $manager(),
                'form' => [Forms\Components\Textarea::make('reason')->label('Alasan')->required()],
                'success' => 'Peminjaman dibatalkan.',
                'run' => fn (Booking $record, array $data) => app(TransitionBooking::class)->cancel($record, $data['reason']),
            ],
            [
                'name' => 'letter', 'label' => 'Surat permohonan', 'icon' => 'heroicon-m-document-text', 'color' => 'gray',
                'visible' => fn (Booking $record) => filled($record->letter_path),
                'form' => [],
                'url' => fn (Booking $record) => self::fileUrl($record->letter_path),
            ],
        ];
    }

    /** Jalankan aksi; penolakan dari database ditampilkan sebagai notifikasi. */
    public static function runAction(array $definition, Booking $record, array $data): void
    {
        try {
            ($definition['run'])($record, $data);
            Notification::make()->success()->title($definition['success'])->send();
        } catch (BookingRejected $exception) {
            Notification::make()->danger()->title('Ditolak sistem')->body($exception->getMessage())->send();
        }
    }

    /**
     * @return array<int, Tables\Actions\Action>
     */
    public static function recordActions(): array
    {
        return array_map(function (array $definition) {
            $action = Tables\Actions\Action::make($definition['name'])->label($definition['label'])->icon($definition['icon'])
                ->color($definition['color'])->visible($definition['visible'])->form($definition['form'])
                ->requiresConfirmation($definition['confirm'] ?? false);

            return isset($definition['url'])
                ? $action->url($definition['url'], shouldOpenInNewTab: true)
                : $action->action(fn (Booking $record, array $data) => self::runAction($definition, $record, $data));
        }, self::actionDefinitions());
    }

    public static function fileUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        $disk = Storage::disk(config('filesystems.default'));

        return method_exists($disk, 'temporaryUrl') && config('filesystems.default') === 's3'
            ? $disk->temporaryUrl($path, now()->addMinutes(15))
            : route('files.private', ['path' => $path]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
            'view' => Pages\ViewBooking::route('/{record}'),
        ];
    }
}
