<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Enums\VehicleStatus;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Vehicle;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = auth()->user();
        $isPartner = $user && $user->isPartner();

        if ($isPartner) {
            $availableVehicles = Vehicle::where('partner_id', $user->partner_id)->where('status', VehicleStatus::Available)->count();
            $rentedVehicles = Vehicle::where('partner_id', $user->partner_id)->where('status', VehicleStatus::Rented)->count();
            $activeRentals = Rental::whereHas('vehicle', fn ($q) => $q->where('partner_id', $user->partner_id))->where('status', RentalStatus::Active)->count();

            $currentMonthStart = Carbon::now()->startOfMonth();
            $monthlyRevenue = (float) Payment::where('status', PaymentStatus::Verified)
                ->where('verified_at', '>=', $currentMonthStart)
                ->whereHas('rental.vehicle', fn ($q) => $q->where('partner_id', $user->partner_id))
                ->sum('amount');
        } else {
            $availableVehicles = Vehicle::where('status', VehicleStatus::Available)->count();
            $rentedVehicles = Vehicle::where('status', VehicleStatus::Rented)->count();
            $activeRentals = Rental::where('status', RentalStatus::Active)->count();

            // Current month revenue from verified payments
            $currentMonth = Carbon::now()->format('Y-m');
            $monthlyRevenueRow = DB::table('v_monthly_revenue')->where('month', $currentMonth)->first();
            $monthlyRevenue = $monthlyRevenueRow ? (float) $monthlyRevenueRow->total_revenue : 0.0;
        }

        return [
            Stat::make('Kendaraan Tersedia', $availableVehicles.' Unit')
                ->description('Siap disewa sekarang')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('Sedang Disewa', $rentedVehicles.' Unit')
                ->description('Unit aktif di tangan pelanggan')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('warning'),

            Stat::make('Rental Aktif', $activeRentals.' Booking')
                ->description('Penyewaan sedang berlangsung')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('primary'),

            Stat::make('Pendapatan Bulan Ini', 'Rp '.number_format($monthlyRevenue, 0, ',', '.'))
                ->description('Bulan '.Carbon::now()->translatedFormat('F Y'))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
        ];
    }
}
