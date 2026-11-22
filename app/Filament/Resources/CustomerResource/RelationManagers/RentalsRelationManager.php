<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Enums\RentalStatus;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RentalsRelationManager extends RelationManager
{
    protected static string $relationship = 'rentals';

    protected static ?string $title = 'Riwayat Rental';

    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('booking_code')
            ->columns([
                TextColumn::make('booking_code')
                    ->label('Kode Booking')
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('vehicle.plate_number')
                    ->label('Kendaraan')
                    ->description(fn ($record) => "{$record->vehicle->brand} {$record->vehicle->model}"),

                TextColumn::make('start_date')
                    ->label('Tanggal Ambil')
                    ->date('d M Y'),

                TextColumn::make('end_date')
                    ->label('Tanggal Kembali')
                    ->date('d M Y'),

                TextColumn::make('total_amount')
                    ->label('Total Biaya')
                    ->money('IDR', locale: 'id'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof RentalStatus ? $state->label() : RentalStatus::from($state)->label())
                    ->color(fn ($state) => $state instanceof RentalStatus ? $state->color() : RentalStatus::from($state)->color()),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
