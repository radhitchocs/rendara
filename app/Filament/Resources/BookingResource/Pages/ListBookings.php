<?php

namespace App\Filament\Resources\BookingResource\Pages;

use App\Filament\Resources\BookingResource;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    public function getTabs(): array
    {
        $tab = fn (string $label, array $statuses) => Tab::make($label)
            ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', $statuses));

        return [
            'aktif' => $tab('Aktif', ['diajukan', 'disetujui_1', 'disetujui', 'dipinjam', 'terlambat']),
            'menunggu' => $tab('Menunggu persetujuan', ['diajukan', 'disetujui_1']),
            'dipinjam' => $tab('Sedang dipinjam', ['dipinjam', 'terlambat']),
            'antre' => $tab('Daftar tunggu', ['draft']),
            'riwayat' => $tab('Riwayat', ['selesai', 'ditolak', 'dibatalkan', 'kedaluwarsa']),
            'semua' => Tab::make('Semua'),
        ];
    }
}
