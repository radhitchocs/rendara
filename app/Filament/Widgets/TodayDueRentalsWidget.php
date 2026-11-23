<?php

namespace App\Filament\Widgets;

use App\Enums\RentalStatus;
use App\Models\Rental;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TodayDueRentalsWidget extends BaseWidget
{
    protected static ?string $heading = 'Rental Jatuh Tempo Hari Ini / Terlambat';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $user = auth()->user();
        $query = Rental::query()
            ->where('status', RentalStatus::Active)
            ->where('end_date', '<=', Carbon::today());

        if ($user && $user->isPartner()) {
            $query->whereHas('vehicle', fn ($q) => $q->where('partner_id', $user->partner_id));
        }

        return $table
            ->query(
                $query->orderBy('end_date')
            )
            ->columns([
                TextColumn::make('booking_code')
                    ->label('Kode')
                    ->weight('bold'),

                TextColumn::make('customer.name')
                    ->label('Pelanggan'),

                TextColumn::make('vehicle.plate_number')
                    ->label('Plat Mobil'),

                TextColumn::make('end_date')
                    ->label('Batas Kembali')
                    ->date('d M Y')
                    ->color(fn ($record) => Carbon::today()->gt($record->end_date) ? 'danger' : 'warning')
                    ->description(fn ($record) => Carbon::today()->gt($record->end_date) ? 'Terlambat '.Carbon::today()->diffInDays($record->end_date).' hari' : 'Hari ini'),
            ])
            ->paginated(false);
    }
}
