<?php

namespace App\Filament\Resources;

use App\Casts\PlateNumber;
use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Filament\Forms\Components\ThousandsInput;
use App\Filament\Resources\VehicleResource\Pages;
use App\Models\Vehicle;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Armada & Driver';

    protected static ?string $navigationLabel = 'Armada Kendaraan';

    protected static ?string $modelLabel = 'Kendaraan';

    protected static ?string $pluralModelLabel = 'Armada Kendaraan';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && $user->isPartner()) {
            $query->where('partner_id', $user->partner_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Informasi Utama')
                    ->schema([
                        Select::make('partner_id')
                            ->label('Mitra Rental')
                            ->relationship('partner', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->visible(fn () => ! auth()->user()?->isPartner())
                            ->default(fn () => auth()->user()?->partner_id)
                            ->columnSpanFull(),

                        Grid::make(3)->schema([
                            Select::make('category_id')
                                ->label('Kategori')
                                ->relationship('category', 'name')
                                ->required()
                                ->preload()
                                ->searchable(),

                            TextInput::make('brand')
                                ->label('Merek')
                                ->placeholder('Contoh: Toyota')
                                ->required(),

                            TextInput::make('model')
                                ->label('Model / Tipe')
                                ->placeholder('Contoh: Avanza 1.5 G')
                                ->required(),
                        ]),

                        Grid::make(3)->schema([
                            TextInput::make('plate_number')
                                ->label('Nomor Plat Polisi')
                                ->placeholder('Contoh: B 1234 ABC')
                                ->required()
                                ->mutateStateForValidationUsing(fn (?string $state): ?string => PlateNumber::normalize($state))
                                ->unique(ignoreRecord: true)
                                ->validationMessages(['unique' => 'Nomor plat ini sudah terdaftar.']),

                            TextInput::make('year')
                                ->label('Tahun Pembuatan')
                                ->numeric()
                                ->minValue(2000)
                                ->maxValue(2030)
                                ->required(),

                            Select::make('transmission')
                                ->label('Transmisi')
                                ->options([
                                    Transmission::Automatic->value => 'Otomatis',
                                    Transmission::Manual->value => 'Manual',
                                ])
                                ->required(),
                        ]),

                        Grid::make(3)->schema([
                            TextInput::make('seats')
                                ->label('Kapasitas Penumpang')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(50)
                                ->suffix('Kursi')
                                ->required(),

                            TextInput::make('fuel_type')
                                ->label('Bahan Bakar')
                                ->placeholder('Contoh: Bensin / Diesel')
                                ->required(),

                            ThousandsInput::rupiah('daily_rate')
                                ->label('Tarif Sewa per Hari')
                                ->required(),
                        ]),

                        Select::make('status')
                            ->label('Status Ketersediaan')
                            ->options([
                                VehicleStatus::Available->value => 'Tersedia',
                                VehicleStatus::Rented->value => 'Sedang Disewa',
                                VehicleStatus::Maintenance->value => 'Dalam Perawatan',
                            ])
                            ->default(VehicleStatus::Available->value)
                            ->required(),

                        FileUpload::make('photo_path')
                            ->disk(config('filesystems.media_disk'))
                            ->visibility('public')
                            ->label('Foto Kendaraan')
                            ->image()
                            ->directory('vehicles')
                            ->maxSize(2048)
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label('Deskripsi & Fasilitas')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')
                    ->disk(config('filesystems.media_disk'))
                    ->label('Foto')
                    ->defaultImageUrl(asset('images/car-placeholder.svg'))
                    ->circular(),

                TextColumn::make('plate_number')
                    ->label('Plat Polisi')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('partner.name')
                    ->label('Mitra')
                    ->searchable()
                    ->sortable()
                    ->visible(fn () => ! auth()->user()?->isPartner()),

                TextColumn::make('brand')
                    ->label('Merek')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('model')
                    ->label('Model')
                    ->searchable(),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                TextColumn::make('daily_rate')
                    ->label('Tarif / Hari')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof VehicleStatus ? $state->label() : VehicleStatus::from($state)->label())
                    ->color(fn ($state) => $state instanceof VehicleStatus ? $state->color() : VehicleStatus::from($state)->color())
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name'),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        VehicleStatus::Available->value => 'Tersedia',
                        VehicleStatus::Rented->value => 'Sedang Disewa',
                        VehicleStatus::Maintenance->value => 'Dalam Perawatan',
                    ]),

                SelectFilter::make('transmission')
                    ->label('Transmisi')
                    ->options([
                        Transmission::Automatic->value => 'Otomatis',
                        Transmission::Manual->value => 'Manual',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicles::route('/'),
            'create' => Pages\CreateVehicle::route('/create'),
            'edit' => Pages\EditVehicle::route('/{record}/edit'),
        ];
    }
}
