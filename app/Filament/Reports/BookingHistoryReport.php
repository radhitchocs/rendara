<?php

namespace App\Filament\Reports;

class BookingHistoryReport extends Report
{
    public function key(): string
    {
        return 'riwayat-peminjaman';
    }

    public function title(): string
    {
        return 'Riwayat Peminjaman';
    }

    public function description(): string
    {
        return 'Setiap pengajuan pada periode ini: peminjam, ruang/alat, waktu, status, dan pemberi keputusan.';
    }

    protected function functionName(): string
    {
        return 'fn_report_booking_history';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('booking_code', 'Kode', 'text', 14),
            new ReportColumn('booking_date', 'Tanggal', 'date', 12),
            new ReportColumn('time_range', 'Jam', 'text', 12),
            new ReportColumn('borrower_name', 'Peminjam', 'text', 26),
            new ReportColumn('borrower_role', 'Peran', 'text', 11),
            new ReportColumn('organization', 'Organisasi', 'text', 18),
            new ReportColumn('unit_name', 'Unit', 'text', 22),
            new ReportColumn('items', 'Ruang/alat', 'text', 30),
            new ReportColumn('purpose', 'Kegiatan', 'text', 30),
            new ReportColumn('participants', 'Peserta', 'int', 9),
            new ReportColumn('status_label', 'Status', 'text', 20),
            new ReportColumn('decided_by', 'Diputuskan oleh', 'text', 34),
            new ReportColumn('submitted_at', 'Diajukan', 'text', 17),
        ];
    }

    protected function summary(array $rows): array
    {
        $statuses = collect($rows)->countBy('status_label');

        return [
            ['label' => 'Total pengajuan', 'value' => count($rows), 'type' => 'int'],
            ['label' => 'Disetujui/dipakai', 'value' => $statuses->only(['Disetujui', 'Sedang dipinjam', 'Selesai', 'Terlambat dikembalikan'])->sum(), 'type' => 'int'],
            ['label' => 'Masih menunggu', 'value' => $statuses->only(['Menunggu persetujuan', 'Disetujui tingkat 1', 'Daftar tunggu'])->sum(), 'type' => 'int'],
            ['label' => 'Ditolak/batal/kedaluwarsa', 'value' => $statuses->only(['Ditolak', 'Dibatalkan', 'Kedaluwarsa'])->sum(), 'type' => 'int'],
        ];
    }
}
