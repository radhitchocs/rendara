<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleAccess;
use App\Filament\Resources\WaitlistResource\Pages;
use App\Models\Waitlist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Antrean dinaikkan otomatis oleh fn_promote_waitlist; di sini hanya dipantau. */
class WaitlistResource extends Resource
{
    use RoleAccess;

    protected static ?string $model = Waitlist::class;

    protected static ?string $navigationIcon = 'heroicon-o-queue-list';

    protected static ?string $navigationGroup = 'Peminjaman';

    protected static ?string $modelLabel = 'Daftar tunggu';

    protected static ?string $pluralModelLabel = 'Daftar tunggu';

    protected static ?int $navigationSort = 5;

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin', 'pimpinan', 'tu', 'laboran'];

    /** @var array<int, string> */
    protected static array $manageRoles = [];

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('booking')->with(['booking.user', 'booking.items.room', 'booking.items.asset', 'booking.items.assetStock']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('booking.code')->label('Kode')->fontFamily('mono')
                    ->url(fn (Waitlist $record) => BookingResource::getUrl('view', ['record' => $record->booking])),
                Tables\Columns\TextColumn::make('booking.purpose')->label('Kegiatan')->description(fn (Waitlist $record) => $record->booking->user->name),
                Tables\Columns\TextColumn::make('booking.period')->label('Waktu')->formatStateUsing(fn (Waitlist $record) => $record->booking->periodLabel()),
                Tables\Columns\TextColumn::make('items')->label('Ruang / alat')->state(fn (Waitlist $record) => $record->booking->itemsSummary()),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (string $state) => match ($state) {
                        'menunggu' => 'warning', 'dinaikkan' => 'success', default => 'gray'
                    }),
                Tables\Columns\TextColumn::make('created_at')->label('Antre sejak')->since('Asia/Jakarta'),
                Tables\Columns\TextColumn::make('promoted_at')->label('Dinaikkan')->dateTime('j M H.i', 'Asia/Jakarta')->placeholder('-'),
            ])
            ->defaultSort('created_at');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListWaitlists::route('/')];
    }
}
