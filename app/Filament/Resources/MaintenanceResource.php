<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaintenanceResource\Pages;
use App\Models\Maintenance;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MaintenanceResource extends Resource
{
    protected static ?string $model = Maintenance::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationGroup = 'Armada & Driver';

    protected static ?string $navigationLabel = 'Perawatan Armada';

    protected static ?string $modelLabel = 'Perawatan';

    protected static ?string $pluralModelLabel = 'Perawatan Armada';

    protected static ?int $navigationSort = 4;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && $user->isPartner()) {
            $query->whereHas('vehicle', fn (Builder $q) => $q->where('partner_id', $user->partner_id));
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Rincian Perawatan Kendaraan')
                    ->schema([
                        Select::make('vehicle_id')
                            ->label('Kendaraan')
                            ->relationship(
                                'vehicle',
                                'plate_number',
                                modifyQueryUsing: fn (Builder $query) => auth()->user()?->isPartner()
                                    ? $query->where('partner_id', auth()->user()->partner_id)
                                    : $query
                            )
                            ->searchable()
                            ->required(),

                        TextInput::make('cost')
                            ->label('Estimasi / Biaya Riil')
                            ->numeric()
                            ->prefix('Rp')
                            ->required(),

                        DatePicker::make('started_at')
                            ->label('Tanggal Masuk Bengkel')
                            ->default(now())
                            ->required(),

                        DatePicker::make('finished_at')
                            ->label('Tanggal Selesai (Kosongkan bila masih berjalan)')
                            ->nullable(),

                        Textarea::make('description')
                            ->label('Uraian Perbaikan / Servis')
                            ->placeholder('Contoh: Ganti oli mesin, servis rem, ganti ban depan kanan')
                            ->required()
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('vehicle.plate_number')
                    ->label('Kendaraan')
                    ->description(fn ($record) => "{$record->vehicle?->brand} {$record->vehicle?->model}")
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('vehicle.partner.name')
                    ->label('Mitra')
                    ->searchable()
                    ->sortable()
                    ->visible(fn () => ! auth()->user()?->isPartner()),

                TextColumn::make('description')
                    ->label('Uraian Servis')
                    ->wrap()
                    ->searchable(),

                TextColumn::make('cost')
                    ->label('Biaya')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                TextColumn::make('started_at')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('finished_at')
                    ->label('Selesai')
                    ->date('d M Y')
                    ->placeholder('Masih di bengkel')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Maintenance $record) => $record->finished_at ? 'Selesai' : 'Sedang Berjalan')
                    ->color(fn (Maintenance $record) => $record->finished_at ? 'success' : 'danger'),
            ])
            ->actions([
                Action::make('finish')
                    ->label('Tandai Selesai')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Maintenance $record) => is_null($record->finished_at))
                    ->requiresConfirmation()
                    ->modalHeading('Selesaikan Perawatan')
                    ->modalDescription('Tandai perawatan ini selesai? Status kendaraan akan otomatis dikembalikan menjadi Tersedia oleh database trigger.')
                    ->action(function (Maintenance $record) {
                        $record->update(['finished_at' => now()->toDateString()]);
                        Notification::make()->title('Perawatan selesai! Status kendaraan kembali tersedia.')->success()->send();
                    }),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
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
