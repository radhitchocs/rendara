<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleAccess;
use App\Filament\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** Ditulis trigger fn_trg_audit; hanya dibaca. */
class AuditLogResource extends Resource
{
    use RoleAccess;

    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'Audit log';

    protected static ?string $pluralModelLabel = 'Audit log';

    protected static ?int $navigationSort = 3;

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin', 'pimpinan'];

    /** @var array<int, string> */
    protected static array $manageRoles = [];

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y H.i.s', 'Asia/Jakarta')->sortable(),
                Tables\Columns\TextColumn::make('table_name')->label('Tabel')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('record_id')->label('ID'),
                Tables\Columns\TextColumn::make('action')->label('Aksi')->badge()
                    ->color(fn (string $state) => match ($state) {
                        'INSERT' => 'success', 'DELETE' => 'danger', default => 'info'
                    }),
                Tables\Columns\TextColumn::make('old_status')->label('Dari')->placeholder('-'),
                Tables\Columns\TextColumn::make('new_status')->label('Menjadi')->placeholder('-'),
                Tables\Columns\TextColumn::make('actor.name')->label('Pelaku')->placeholder('sistem'),
                Tables\Columns\TextColumn::make('changes')->label('Perubahan')->formatStateUsing(fn ($state) => collect($state)->except(['created_at'])->keys()->implode(', '))
                    ->limit(60)->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('table_name')->label('Tabel')
                    ->options(collect(['bookings', 'approvals', 'handovers', 'maintenances', 'waitlists', 'penalty_points'])->mapWithKeys(fn ($t) => [$t => $t])),
                Tables\Filters\SelectFilter::make('action')->options(['INSERT' => 'INSERT', 'UPDATE' => 'UPDATE', 'DELETE' => 'DELETE']),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAuditLogs::route('/')];
    }
}
