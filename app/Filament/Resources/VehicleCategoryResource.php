<?php

namespace App\Filament\Resources;

use App\Enums\VehicleType;
use App\Filament\Resources\VehicleCategoryResource\Pages;
use App\Models\VehicleCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

class VehicleCategoryResource extends Resource
{
    protected static ?string $model = VehicleCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Armada & Driver';

    protected static ?string $navigationLabel = 'Kategori Kendaraan';

    protected static ?string $modelLabel = 'Kategori Kendaraan';

    protected static ?string $pluralModelLabel = 'Kategori Kendaraan';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label('Nama Kategori')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state))),

                Select::make('type')
                    ->label('Tipe Kendaraan')
                    ->options([
                        VehicleType::Car->value => 'Mobil',
                        VehicleType::Motorcycle->value => 'Motor',
                    ])
                    ->default(VehicleType::Car->value)
                    ->required(),

                TextInput::make('slug')
                    ->label('Slug URL')
                    ->helperText('Dipakai di filter peta & katalog. Spasi & huruf besar dirapikan otomatis.')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state)))
                    ->mutateStateForValidationUsing(fn (?string $state): string => Str::slug((string) $state))
                    ->mutateDehydratedStateUsing(fn (?string $state): string => Str::slug((string) $state))
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('type', $get('type') instanceof VehicleType ? $get('type')->value : $get('type')))
                    ->validationMessages(['unique' => 'Slug ini sudah dipakai kategori lain dengan tipe yang sama.'])
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Kategori')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof VehicleType ? $state->label() : ($state === 'motorcycle' ? 'Motor' : 'Mobil'))
                    ->color(fn ($state) => ($state === 'motorcycle' || $state === VehicleType::Motorcycle) ? 'info' : 'primary')
                    ->sortable(),

                TextColumn::make('slug')
                    ->label('Slug')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('vehicles_count')
                    ->label('Jumlah Armada')
                    ->counts('vehicles')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            'index' => Pages\ListVehicleCategories::route('/'),
            'create' => Pages\CreateVehicleCategory::route('/create'),
            'edit' => Pages\EditVehicleCategory::route('/{record}/edit'),
        ];
    }
}
