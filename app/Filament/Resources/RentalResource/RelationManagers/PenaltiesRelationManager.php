<?php

namespace App\Filament\Resources\RentalResource\RelationManagers;

use App\Enums\PenaltyType;
use App\Filament\Forms\Components\ThousandsInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PenaltiesRelationManager extends RelationManager
{
    protected static string $relationship = 'penalties';

    protected static ?string $title = 'Denda & Kerusakan';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('type')
                    ->label('Jenis Denda')
                    ->options([
                        PenaltyType::Late->value => 'Keterlambatan Pengembalian',
                        PenaltyType::Damage->value => 'Kerusakan Kendaraan',
                        PenaltyType::Fuel->value => 'Penggantian BBM',
                        PenaltyType::Other->value => 'Lain-lain',
                    ])
                    ->required(),

                ThousandsInput::rupiah('amount')
                    ->label('Nominal Denda')
                    ->required(),

                Textarea::make('notes')
                    ->label('Keterangan / Rincian')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('type')
            ->columns([
                TextColumn::make('type')
                    ->label('Jenis Denda')
                    ->formatStateUsing(fn ($state) => $state instanceof PenaltyType ? $state->label() : PenaltyType::from($state)->label())
                    ->badge()
                    ->color(fn ($state) => ($state === PenaltyType::Late || $state === PenaltyType::Late->value) ? 'danger' : 'warning'),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR', locale: 'id')
                    ->weight('bold'),

                TextColumn::make('notes')
                    ->label('Keterangan')
                    ->wrap(),

                TextColumn::make('created_at')
                    ->label('Tercatat Pada')
                    ->dateTime('d M Y H:i'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah Denda'),
            ])
            ->actions([
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
