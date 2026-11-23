<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Models\MonthlyRevenue;
use App\Models\Payment;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class RevenueChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Tren Pendapatan 6 Bulan Terakhir (Dari Database View)';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $user = auth()->user();
        $isPartner = $user && $user->isPartner();

        $labels = [];
        $data = [];

        if ($isPartner) {
            $partnerRevenues = Payment::query()
                ->selectRaw("to_char(verified_at, 'YYYY-MM') as month, coalesce(sum(amount), 0) as total_revenue")
                ->where('status', PaymentStatus::Verified)
                ->whereHas('rental.vehicle', fn ($q) => $q->where('partner_id', $user->partner_id))
                ->where('verified_at', '>=', Carbon::now()->subMonths(5)->startOfMonth())
                ->groupByRaw("to_char(verified_at, 'YYYY-MM')")
                ->pluck('total_revenue', 'month')
                ->toArray();

            for ($i = 5; $i >= 0; $i--) {
                $m = Carbon::now()->subMonths($i);
                $key = $m->format('Y-m');
                $labels[] = $m->translatedFormat('M Y');
                $data[] = (float) ($partnerRevenues[$key] ?? 0);
            }
        } else {
            // Fetch last 6 months from PostgreSQL view v_monthly_revenue
            $revenues = MonthlyRevenue::orderBy('month', 'desc')
                ->take(6)
                ->get()
                ->reverse();

            if ($revenues->isEmpty()) {
                // Placeholder 6 months if fresh
                for ($i = 5; $i >= 0; $i--) {
                    $m = Carbon::now()->subMonths($i);
                    $labels[] = $m->translatedFormat('M Y');
                    $data[] = 0;
                }
            } else {
                foreach ($revenues as $rev) {
                    $labels[] = Carbon::createFromFormat('Y-m', $rev->month)->translatedFormat('M Y');
                    $data[] = (float) $rev->total_revenue;
                }
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Pendapatan Terverifikasi (Rp)',
                    'data' => $data,
                    'borderColor' => '#F59E0B',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.15)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
