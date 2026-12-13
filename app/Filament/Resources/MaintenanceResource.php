<?php

namespace App\Filament\Resources;

use App\Enums\MaintenanceStatus;
use App\Filament\Concerns\RoleAccess;
use App\Filament\Concerns\ScopesToManagedUnit;
use App\Filament\Resources\MaintenanceResource\Pages;
use App\Models\Maintenance;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** Perawatan ruang/aset; selama terjadwal/berjalan mengunci jadwal (occupancies) lewat trigger. */
class MaintenanceResource extends Resource
{
    use RoleAccess;
    use ScopesToManagedUnit;

    protected static ?string $model = Maintenance::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationGroup = 'Peminjaman';

    protected static ?string $modelLabel = 'Perawatan';

    protected static ?string $pluralModelLabel = 'Perawatan';

    protected static ?int $navigationSort = 4;

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin', 'pimpinan', 'tu', 'laboran'];

    /** @var array<int, string> */
    protected static array $manageRoles = ['superadmin', 'tu', 'laboran'];

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('title')->label('Pekerjaan')->required()->maxLength(255)->columnSpanFull(),
                Forms\Components\Select::make('unit_id')->label('Unit pengelola')->relationship('unit', 'name')->required()
                    ->default(fn () => auth()->user()?->unit_id),
                Forms\Components\ToggleButtons::make('target')->label('Objek')->options(['room' => 'Ruang', 'asset' => 'Aset'])->inline()
                    ->default('room')->live()->dehydrated(false)
                    ->afterStateHydrated(fn ($component, $record) => $component->state($record?->asset_id ? 'asset' : 'room')),
                Forms\Components\Select::make('room_id')->label('Ruang')->relationship('room', 'name')->searchable()->preload()
                    ->visible(fn (Get $get) => $get('target') !== 'asset')->required(fn (Get $get) => $get('target') !== 'asset'),
                Forms\Components\Select::make('asset_id')->label('Aset')->relationship('asset', 'name')->searchable()->preload()
                    ->visible(fn (Get $get) => $get('target') === 'asset')->required(fn (Get $get) => $get('target') === 'asset'),
                Forms\Components\DateTimePicker::make('period.start')->label('Mulai')->seconds(false)->required()->timezone('Asia/Jakarta'),
                Forms\Components\DateTimePicker::make('period.end')->label('Selesai')->seconds(false)->required()->after('period.start')->timezone('Asia/Jakarta'),
                Forms\Components\Select::make('status')->label('Status')
                    ->options(collect(MaintenanceStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))->default('terjadwal')->required(),
                Forms\Components\TextInput::make('cost')->label('Biaya')->numeric()->prefix('Rp')->default(0),
                Forms\Components\Textarea::make('description')->label('Rincian')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('Pekerjaan')->searchable(),
                Tables\Columns\TextColumn::make('room.name')->label('Objek')->formatStateUsing(fn ($state, $record) => $record->room?->name ?? $record->asset?->name)
                    ->default(fn ($record) => $record->asset?->name),
                // period adalah array [start, end]; dihitung per record agar Filament tidak memecahnya per elemen.
                Tables\Columns\TextColumn::make('period')->label('Waktu')
                    ->state(fn (Maintenance $record) => $record->period
                        ? $record->period['start']->translatedFormat('j M H.i').' – '.$record->period['end']->translatedFormat('j M H.i')
                        : '-'),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (MaintenanceStatus $state) => $state->label())->color(fn (MaintenanceStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('cost')->label('Biaya')->money('IDR', locale: 'id'),
                Tables\Columns\TextColumn::make('unit.name')->label('Unit')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(collect(MaintenanceStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaintenances::route('/'),
            'create' => Pages\CreateMaintenance::route('/create'),
            'edit' => Pages\EditMaintenance::route('/{record}/edit'),
        ];
    }
}
