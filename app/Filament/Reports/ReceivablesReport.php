<?php

namespace App\Filament\Reports;

class ReceivablesReport extends Report
{
    public function key(): string
    {
        return 'piutang';
    }

    public function title(): string
    {
        return 'Piutang';
    }

    public function description(): string
    {
        return 'Sewa terkonfirmasi/berjalan/selesai (mulai dalam periode) yang masih punya sisa tagihan, dari view v_rental_balance.';
    }

    protected function functionName(): string
    {
        return 'fn_report_receivables';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('booking_code', 'Kode Booking', 'text', 15),
            new ReportColumn('customer_name', 'Pelanggan', 'text', 22),
            new ReportColumn('customer_phone', 'Telepon', 'text', 15),
            new ReportColumn('partner_name', 'Mitra', 'text', 24),
            new ReportColumn('vehicle_label', 'Kendaraan', 'text', 32),
            new ReportColumn('rent_end', 'Selesai Sewa', 'date', 13),
            new ReportColumn('rental_status', 'Status', 'text', 18),
            new ReportColumn('bill_amount', 'Tagihan', 'money', 15),
            new ReportColumn('penalty_amount', 'Denda', 'money', 14),
            new ReportColumn('paid_amount', 'Terbayar', 'money', 15),
            new ReportColumn('balance_due', 'Sisa', 'money', 15),
            new ReportColumn('days_overdue', 'Lewat (hari)', 'int', 12),
        ];
    }

    protected function summary(array $rows): array
    {
        return [
            ['label' => 'Total sisa tagihan', 'value' => $this->sum($rows, 'balance_due'), 'type' => 'money'],
            ['label' => 'Jumlah booking', 'value' => count($rows), 'type' => 'int'],
            ['label' => 'Sudah lewat tanggal selesai', 'value' => count(array_filter($rows, fn (array $row): bool => $row['days_overdue'] > 0)), 'type' => 'int'],
            ['label' => 'Total denda tercatat', 'value' => $this->sum($rows, 'penalty_amount'), 'type' => 'money'],
        ];
    }
}
