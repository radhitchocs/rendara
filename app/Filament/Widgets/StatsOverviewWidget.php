<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ApprovalResource;
use App\Models\Approval;
use App\Models\Booking;
use App\Models\Maintenance;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Ringkasan per peran — angka otomatis tersaring RLS & unit pengguna. */
class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $scope = fn ($query) => auth()->user()->role->isUnitManager() ? $query->whereIn('unit_id', auth()->user()->managedUnitIds()) : $query;

        return [
            Stat::make('Menunggu persetujuan Anda', ApprovalResource::actionableQuery(Approval::query())->count())
                ->icon('heroicon-o-check-badge')->color('warning')->url(ApprovalResource::getUrl()),
            Stat::make('Peminjaman hari ini', $scope(Booking::query())
                ->whereIn('status', ['diajukan', 'disetujui_1', 'disetujui', 'dipinjam', 'terlambat'])
                ->whereRaw("period && fn_wib_range((now() AT TIME ZONE 'Asia/Jakarta')::date, '00:00', '23:59')")->count())
                ->icon('heroicon-o-calendar-days'),
            Stat::make('Sedang dipinjam', $scope(Booking::query())->where('status', 'dipinjam')->count())->icon('heroicon-o-arrow-up-tray')->color('primary'),
            Stat::make('Terlambat dikembalikan', $scope(Booking::query())->where('status', 'terlambat')->count())->icon('heroicon-o-clock')->color('danger'),
            Stat::make('Perawatan aktif', $scope(Maintenance::query())->whereIn('status', ['terjadwal', 'berjalan'])->count())->icon('heroicon-o-wrench-screwdriver'),
        ];
    }
}
