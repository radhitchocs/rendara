<?php

namespace App\Filament\Reports;

class BookingRecapReport extends Report
{
    public function key(): string
    {
        return 'rekap-peminjaman';
    }

    public function title(): string
    {
        return 'Rekap Peminjaman';
    }

    public function description(): string
    {
        return 'Pengajuan per unit dan per peminjam dengan subtotal unit dan total (GROUPING SETS).';
    }

    protected function functionName(): string
    {
        return 'fn_report_booking_recap';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('unit_name', 'Unit', 'text', 24),
            new ReportColumn('borrower_name', 'Peminjam', 'text', 28),
            new ReportColumn('bookings', 'Pengajuan', 'int', 10),
            new ReportColumn('approved', 'Disetujui', 'int', 10),
            new ReportColumn('rejected', 'Ditolak', 'int', 9),
            new ReportColumn('cancelled', 'Batal/kedaluwarsa', 'int', 15),
            new ReportColumn('waitlisted', 'Lewat antrean', 'int', 12),
            new ReportColumn('booked_hours', 'Jam dipakai', 'decimal', 11),
        ];
    }

    protected function summary(array $rows): array
    {
        $total = collect($rows)->firstWhere('unit_name', 'TOTAL') ?? [];

        return [
            ['label' => 'Total pengajuan', 'value' => $total['bookings'] ?? 0, 'type' => 'int'],
            ['label' => 'Disetujui', 'value' => $total['approved'] ?? 0, 'type' => 'int'],
            ['label' => 'Ditolak', 'value' => $total['rejected'] ?? 0, 'type' => 'int'],
            ['label' => 'Total jam dipakai', 'value' => $total['booked_hours'] ?? 0, 'type' => 'decimal'],
        ];
    }
}
