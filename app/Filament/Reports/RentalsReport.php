<?php

namespace App\Filament\Reports;

use App\Enums\RentalStatus;

class RentalsReport extends Report
{
    public function key(): string
    {
        return 'transaksi';
    }

    public function title(): string
    {
        return 'Transaksi Sewa';
    }

    public function description(): string
    {
        return 'Booking yang dibuat dalam periode beserta statusnya, lama sewa, dan nilai tagihan.';
    }

    protected function functionName(): string
    {
        return 'fn_report_rentals';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('booking_code', 'Kode Booking', 'text', 15),
            new ReportColumn('booked_on', 'Tgl Pesan', 'date', 13),
            new ReportColumn('customer_name', 'Pelanggan', 'text', 22),
            new ReportColumn('partner_name', 'Mitra', 'text', 24),
            new ReportColumn('vehicle_label', 'Kendaraan', 'text', 32),
            new ReportColumn('rent_start', 'Mulai', 'date', 13),
            new ReportColumn('rent_end', 'Selesai', 'date', 13),
            new ReportColumn('rent_days', 'Hari', 'int', 7),
            new ReportColumn('with_driver', 'Sopir', 'bool', 8),
            new ReportColumn('rental_status', 'Status', 'text', 20),
            new ReportColumn('bill_amount', 'Tagihan', 'money', 16),
        ];
    }

    protected function summary(array $rows): array
    {
        $cancelled = RentalStatus::Cancelled->label();
        $completed = RentalStatus::Completed->label();
        $count = count($rows);
        $cancelledCount = count(array_filter($rows, fn (array $row): bool => $row['rental_status'] === $cancelled));
        $kept = array_filter($rows, fn (array $row): bool => $row['rental_status'] !== $cancelled);

        return [
            ['label' => 'Jumlah booking', 'value' => $count, 'type' => 'int'],
            ['label' => 'Selesai', 'value' => count(array_filter($rows, fn (array $row): bool => $row['rental_status'] === $completed)), 'type' => 'int'],
            ['label' => 'Dibatalkan / kedaluwarsa', 'value' => $cancelledCount, 'type' => 'int'],
            ['label' => 'Rasio batal', 'value' => $count ? round(100 * $cancelledCount / $count, 1) : 0, 'type' => 'percent'],
            ['label' => 'Rata-rata lama sewa (hari)', 'value' => $count ? round(array_sum(array_column($rows, 'rent_days')) / $count, 1) : 0, 'type' => 'decimal'],
            ['label' => 'Nilai booking tidak batal', 'value' => $this->sum($kept, 'bill_amount'), 'type' => 'money'],
        ];
    }
}
