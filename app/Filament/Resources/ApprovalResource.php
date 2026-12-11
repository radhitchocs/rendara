<?php

namespace App\Filament\Resources;

use App\Actions\TransitionBooking;
use App\Enums\ApprovalDecision;
use App\Exceptions\BookingRejected;
use App\Filament\Concerns\RoleAccess;
use App\Filament\Resources\ApprovalResource\Pages;
use App\Models\Approval;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Antrean persetujuan milik pengguna: tingkat 1 untuk pengelola unit, tingkat 2 untuk pimpinan.
 * "Proses berikutnya" mengambil satu baris dengan FOR UPDATE SKIP LOCKED sehingga dua approver
 * yang bekerja bersamaan tidak pernah memproses pengajuan yang sama.
 */
class ApprovalResource extends Resource
{
    use RoleAccess;

    protected static ?string $model = Approval::class;

    protected static ?string $navigationIcon = 'heroicon-o-check-badge';

    protected static ?string $navigationGroup = 'Peminjaman';

    protected static ?string $navigationLabel = 'Antrean persetujuan';

    protected static ?string $modelLabel = 'Persetujuan';

    protected static ?string $pluralModelLabel = 'Antrean persetujuan';

    protected static ?int $navigationSort = 2;

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin', 'pimpinan', 'tu', 'laboran'];

    /** @var array<int, string> */
    protected static array $manageRoles = [];

    public static function getEloquentQuery(): Builder
    {
        return self::actionableQuery(parent::getEloquentQuery());
    }

    public static function actionableQuery(Builder $query): Builder
    {
        $user = auth()->user();

        $query->with(['booking.user', 'booking.unit', 'booking.items.room', 'booking.items.asset', 'booking.items.assetStock'])
            ->where('decision', ApprovalDecision::Menunggu)
            ->whereHas('booking', fn ($q) => $q->whereIn('status', ['diajukan', 'disetujui_1']));

        return match ($user?->role->value) {
            'superadmin' => $query,
            'pimpinan' => $query->where('level', 2)->whereHas('booking.approvals', fn ($q) => $q->where('level', 1)->where('decision', 'disetujui')),
            'tu', 'laboran' => $query->where('level', 1)->whereHas('booking', fn ($q) => $q->whereIn('unit_id', $user->managedUnitIds())),
            default => $query->whereRaw('false'),
        };
    }

    public static function getNavigationBadge(): ?string
    {
        $count = self::actionableQuery(Approval::query())->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        $decide = function (Approval $approval, ApprovalDecision $decision, ?string $note): void {
            try {
                app(TransitionBooking::class)->decide($approval, $decision, $note);
                Notification::make()->success()->title($decision === ApprovalDecision::Disetujui ? 'Disetujui.' : 'Ditolak.')->send();
            } catch (BookingRejected $exception) {
                Notification::make()->danger()->title('Ditolak sistem')->body($exception->getMessage())->send();
            }
        };

        return $table
            ->columns([
                // Layar < md (HP): kegiatan, waktu, dan tombol keputusan; kolom lain muncul di tablet/desktop.
                Tables\Columns\TextColumn::make('booking.code')->label('Kode')->fontFamily('mono')->size('sm')->visibleFrom('md')
                    ->url(fn (Approval $record) => BookingResource::getUrl('view', ['record' => $record->booking])),
                Tables\Columns\TextColumn::make('booking.purpose')->label('Kegiatan')->wrap()
                    ->description(fn (Approval $record) => $record->booking->user->name.' · Tingkat '.$record->level),
                Tables\Columns\TextColumn::make('booking.period')->label('Waktu')->formatStateUsing(fn (Approval $record) => $record->booking->periodLabel())->wrap(),
                Tables\Columns\TextColumn::make('items')->label('Ruang / alat')->state(fn (Approval $record) => $record->booking->itemsSummary())->wrap()->visibleFrom('md'),
                Tables\Columns\TextColumn::make('level')->label('Tingkat')->badge()->formatStateUsing(fn ($state) => $state === 1 ? '1 · Pengelola' : '2 · Pimpinan')->visibleFrom('md'),
                Tables\Columns\TextColumn::make('created_at')->label('Menunggu sejak')->since('Asia/Jakarta')->visibleFrom('lg'),
            ])
            ->defaultSort('created_at')
            ->recordUrl(fn (Approval $record) => BookingResource::getUrl('view', ['record' => $record->booking]))
            ->headerActions([
                Tables\Actions\Action::make('next')->label('Proses berikutnya')->icon('heroicon-m-forward')->color('primary')
                    ->modalDescription('Mengambil pengajuan terlama yang belum dikunci approver lain (FOR UPDATE SKIP LOCKED), lalu memutuskannya.')
                    ->form([
                        Forms\Components\Radio::make('decision')->label('Keputusan')->options(['disetujui' => 'Setujui', 'ditolak' => 'Tolak'])->default('disetujui')->required()->live(),
                        Forms\Components\Textarea::make('note')->label('Catatan / alasan')->required(fn (Forms\Get $get) => $get('decision') === 'ditolak'),
                    ])
                    ->action(function (array $data) use ($decide) {
                        DB::transaction(function () use ($data, $decide) {
                            $approval = self::actionableQuery(Approval::query())->orderBy('created_at')->lock('FOR UPDATE SKIP LOCKED')->first();
                            if (! $approval) {
                                Notification::make()->info()->title('Antrean kosong.')->send();

                                return;
                            }
                            $decide($approval, ApprovalDecision::from($data['decision']), $data['note'] ?? null);
                        });
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')->label('Setujui')->icon('heroicon-m-check-circle')->color('success')
                    ->form([Forms\Components\Textarea::make('note')->label('Catatan (opsional)')])
                    ->action(fn (Approval $record, array $data) => $decide($record, ApprovalDecision::Disetujui, $data['note'] ?? null)),
                Tables\Actions\Action::make('reject')->label('Tolak')->icon('heroicon-m-x-circle')->color('danger')
                    ->form([Forms\Components\Textarea::make('note')->label('Alasan penolakan')->required()])
                    ->action(fn (Approval $record, array $data) => $decide($record, ApprovalDecision::Ditolak, $data['note'])),
            ])
            ->emptyStateHeading('Tidak ada pengajuan yang menunggu Anda')
            ->poll('30s');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListApprovals::route('/')];
    }
}
