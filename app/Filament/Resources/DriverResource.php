<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DriverResource\Pages;
use App\Models\Driver;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DriverResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Armada & Driver';

    protected static ?string $navigationLabel = 'Sopir / Driver';

    protected static ?string $modelLabel = 'Sopir';

    protected static ?string $pluralModelLabel = 'Sopir / Driver';

    protected static ?int $navigationSort = 3;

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
                Section::make('Data Sopir')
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

                        TextInput::make('name')
                            ->label('Nama Sopir')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label('Nomor WhatsApp / HP')
                            ->tel()
                            ->required(),

                        TextInput::make('daily_fee')
                            ->label('Tarif Jasa per Hari')
                            ->numeric()
                            ->prefix('Rp')
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Status Aktif')
                            ->default(true)
                            ->required(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Sopir')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('partner.name')
                    ->label('Mitra')
                    ->searchable()
                    ->sortable()
                    ->visible(fn () => ! auth()->user()?->isPartner()),

                TextColumn::make('phone')
                    ->label('Nomor HP')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('daily_fee')
                    ->label('Tarif / Hari')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('rentals_count')
                    ->label('Penugasan')
                    ->counts('rentals')
                    ->badge()
                    ->color('info'),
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
            'index' => Pages\ListDrivers::route('/'),
            'create' => Pages\CreateDriver::route('/create'),
            'edit' => Pages\EditDriver::route('/{record}/edit'),
        ];
    }
}
