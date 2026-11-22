<?php

namespace App\Filament\Widgets;

use App\Models\MonthlyRevenue;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class RevenueChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Tren Pendapatan 6 Bulan Terakhir (Dari Database View)';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        // Fetch last 6 months from PostgreSQL view v_monthly_revenue
        $revenues = MonthlyRevenue::orderBy('month', 'desc')
            ->take(6)
            ->get()
            ->reverse();

        $labels = [];
        $data = [];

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
