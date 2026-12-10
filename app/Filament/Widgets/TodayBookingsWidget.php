<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Resources\BookingResource;
use App\Models\Booking;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TodayBookingsWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Peminjaman hari ini';

    public function table(Table $table): Table
    {
        $query = Booking::query()->with(['user', 'items.room', 'items.asset', 'items.assetStock'])
            ->whereIn('status', ['diajukan', 'disetujui_1', 'disetujui', 'dipinjam', 'terlambat', 'selesai'])
            ->whereRaw("period && fn_wib_range((now() AT TIME ZONE 'Asia/Jakarta')::date, '00:00', '23:59')")
            ->orderByRaw('lower(period)');

        if (auth()->user()->role->isUnitManager()) {
            $query->whereIn('unit_id', auth()->user()->managedUnitIds());
        }

        return $table
            ->query($query)
            ->columns([
                Tables\Columns\TextColumn::make('period')->label('Jam')->formatStateUsing(fn (Booking $r) => $r->period['start']->format('H.i').'–'.$r->period['end']->format('H.i')),
                Tables\Columns\TextColumn::make('purpose')->label('Kegiatan')->description(fn (Booking $r) => $r->user->name),
                Tables\Columns\TextColumn::make('items')->label('Ruang / alat')->state(fn (Booking $r) => $r->itemsSummary()),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (BookingStatus $state) => $state->label())->color(fn (BookingStatus $state) => $state->color()),
            ])
            ->recordUrl(fn (Booking $record) => BookingResource::getUrl('view', ['record' => $record]))
            ->paginated([5])
            ->emptyStateHeading('Belum ada peminjaman hari ini');
    }
}
