<?php

namespace Database\Seeders;

use App\Actions\SubmitBooking;
use App\Actions\TransitionBooking;
use App\Casts\TimeRange;
use App\Enums\ApprovalDecision;
use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\AssetStock;
use App\Models\Booking;
use App\Models\Maintenance;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Skenario demo relatif terhadap hari ini (WIB): selesai, terlambat + sanksi, rusak + sanksi,
 * disetujui, menunggu, daftar tunggu, disetujui tingkat 1, ditolak, dibatalkan, kedaluwarsa,
 * sedang dipinjam, dan perawatan. Waktu dipilih di luar jam kuliah agar tidak bentrok.
 */
class DemoBookingSeeder extends Seeder
{
    private SubmitBooking $submit;

    private TransitionBooking $transition;

    /** @var array<string, User> */
    private array $users;

    public function run(): void
    {
        // Seeder membuat riwayat: izinkan pengajuan dengan waktu yang sudah lewat
        DB::select("select set_config('app.allow_past', 'on', false)");

        $this->submit = app(SubmitBooking::class);
        $this->transition = app(TransitionBooking::class);
        $this->users = User::all()->keyBy(fn (User $user) => strtok($user->email, '@'))->all();

        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $at = fn (int $days, string $time) => $today->addDays($days)->setTimeFromTimeString($time);
        $room = fn (string $code) => ['type' => 'ruang', 'id' => Room::where('code', $code)->value('id')];
        $asset = fn (string $code) => ['type' => 'aset', 'id' => Asset::where('code', $code)->value('id')];
        $stock = fn (string $code, int $qty) => ['type' => 'stok', 'id' => AssetStock::where('code', $code)->value('id'), 'quantity' => $qty];

        // 1. Selesai tepat waktu — R. Seminar (2 tingkat)
        $done = $this->book('ormawa', 'Seminar Nasional Himpunan', 110, $at(-5, '08:00'), $at(-5, '12:00'), [$room('GS2-SEMINAR'), $stock('KURSI-TU', 10)], 'Himpunan Mahasiswa Informatika');
        $this->approve($done, 'tu', 'pimpinan');
        $this->handover($done, $at(-5, '07:55'), $at(-5, '11:50'));

        // 2. Terlambat 60 menit → 3 poin
        $late = $this->book('mahasiswa2', 'Presentasi tugas kelompok', 5, $at(-2, '18:00'), $at(-2, '20:00'), [$asset('PRJ-TU-01'), $stock('HDMI-TU', 1)]);
        $this->approve($late, 'tu');
        $this->handover($late, $at(-2, '17:55'), $at(-2, '21:00'));

        // 3. Rusak → 5 poin, VR headset berstatus rusak (total 8 poin, belum diblokir)
        $damaged = $this->book('mahasiswa2', 'Uji coba aplikasi VR', 3, $at(-1, '18:00'), $at(-1, '20:00'), [$asset('VR-INS-01')]);
        $this->approve($damaged, 'laboran', 'pimpinan');
        $this->handover($damaged, $at(-1, '17:58'), $at(-1, '19:55'), damaged: 'Strap kepala patah');

        // 4. Sedang dipinjam sepanjang hari ini — R. Seminar
        $ongoing = $this->book('ormawa', 'Pameran Karya Mahasiswa', 100, $at(0, '07:00'), $at(0, '21:00'), [$room('GS2-SEMINAR'), $stock('TERM-TU', 4)], 'Himpunan Mahasiswa Informatika');
        $this->approve($ongoing, 'tu', 'pimpinan');
        $this->handover($ongoing, $at(0, '06:50'));

        // 5. Menunggu persetujuan hari ini — R. Kelas 303
        $this->book('mahasiswa', 'Rapat koordinasi kepanitiaan', 25, $at(0, '18:00'), $at(0, '20:00'), [$room('GS2-303')]);

        // 6. Disetujui untuk besok — R. Kelas 301 + kursi lipat
        $approved = $this->book('ormawa', 'Latihan lomba debat', 30, $at(1, '18:00'), $at(1, '20:30'), [$room('GS2-301'), $stock('KURSI-TU', 20)], 'Himpunan Mahasiswa Informatika');
        $this->approve($approved, 'tu');

        // 7. Menunggu + 8. daftar tunggu untuk slot yang sama — R. Kelas 205
        $this->book('mahasiswa', 'Belajar bersama persiapan UAS', 30, $at(2, '18:30'), $at(2, '20:30'), [$room('GS2-205'), $asset('PRJ-TU-02'), $stock('HDMI-TU', 2)]);
        $this->submit->handle($this->users['dosen'], [
            'purpose' => 'Kelas pengganti', 'participants' => 35,
            'start' => $at(2, '19:00'), 'end' => $at(2, '20:00'), 'items' => [$room('GS2-205')],
        ], waitlist: true);

        // 9. Disetujui tingkat 1, menunggu pimpinan — R. Seminar
        $levelOne = $this->book('dosen', 'Kuliah tamu industri', 90, $at(3, '13:00'), $at(3, '16:00'), [$room('GS2-SEMINAR')]);
        $this->approve($levelOne, 'tu');

        // 10. Ditolak
        $rejected = $this->book('mahasiswa', 'Latihan coding mandiri', 10, $at(-3, '18:00'), $at(-3, '20:00'), [$room('GS2-LAB-SAINSDATA')]);
        $this->transition->decide($rejected->approvals()->first(), ApprovalDecision::Ditolak, 'Lab dijadwalkan untuk pemeliharaan jaringan.');

        // 11. Dibatalkan pemohon
        $cancelled = $this->book('ormawa', 'Rapat pengurus', 15, $at(4, '18:00'), $at(4, '20:00'), [$room('GS2-304')], 'Himpunan Mahasiswa Informatika');
        $this->transition->cancel($cancelled, 'Acara dipindah ke daring.');

        // 12. Kedaluwarsa (tidak diproses sampai waktu mulai)
        $expired = $this->book('mahasiswa', 'Diskusi kelompok', 8, $at(-4, '18:00'), $at(-4, '20:00'), [$room('GS2-302')]);
        $expired->update(['status' => BookingStatus::Kedaluwarsa]);

        // Perawatan: toilet sedang diperbaiki, proyektor diservis, Lab MSI servis AC malam hari
        $tu = Unit::where('code', 'TU-FIK')->value('id');
        Maintenance::create([
            'unit_id' => $tu, 'room_id' => Room::where('code', 'GS2-WC2B')->value('id'), 'title' => 'Perbaikan saluran air',
            'period' => TimeRange::literal($at(0, '07:00'), $at(2, '21:00')), 'cost' => 750000, 'status' => 'berjalan',
        ]);
        Maintenance::create([
            'unit_id' => $tu, 'asset_id' => Asset::where('code', 'PRJ-TU-03')->value('id'), 'title' => 'Servis lampu proyektor',
            'period' => TimeRange::literal($at(-1, '08:00'), $at(5, '17:00')), 'cost' => 450000, 'status' => 'berjalan',
        ]);
        Maintenance::create([
            'unit_id' => Unit::where('code', 'LAB-MSI')->value('id'), 'room_id' => Room::where('code', 'GS2-LAB-MSI')->value('id'),
            'title' => 'Servis AC berkala', 'period' => TimeRange::literal($at(2, '18:00'), $at(3, '07:00')), 'cost' => 1200000, 'status' => 'terjadwal',
        ]);

        // Data demo: beri durasi persetujuan yang bervariasi (30 menit–30 jam) agar laporan durasi bermakna
        DB::statement('UPDATE approvals SET decided_at = created_at + make_interval(mins => (30 + (id * 397) % 1800)::integer) WHERE decided_at IS NOT NULL');
        DB::select('SELECT fn_refresh_report_views()');
        DB::select("select set_config('app.allow_past', '', false)");
    }

    /**
     * @param  array<int, array{type: string, id: int, quantity?: int}>  $items
     */
    private function book(string $user, string $purpose, int $participants, CarbonImmutable $start, CarbonImmutable $end, array $items, ?string $organization = null): Booking
    {
        return $this->submit->handle($this->users[$user], [
            'purpose' => $purpose,
            'participants' => $participants,
            'organization' => $organization,
            'start' => $start,
            'end' => $end,
            'items' => $items,
        ]);
    }

    private function approve(Booking $booking, string ...$approvers): void
    {
        foreach ($booking->approvals()->orderBy('level')->get() as $index => $approval) {
            if (! isset($approvers[$index])) {
                return;
            }
            $approval->update(['approver_id' => $this->users[$approvers[$index]]->id]);
            $this->transition->decide($approval, ApprovalDecision::Disetujui, 'Disetujui.');
        }
    }

    private function handover(Booking $booking, CarbonImmutable $out, ?CarbonImmutable $in = null, ?string $damaged = null): void
    {
        $handover = $this->transition->checkOut($booking->refresh(), ['kebersihan' => true, 'kelengkapan' => true], 'Diserahkan dalam kondisi baik.');
        $handover->update(['checked_out_at' => $out, 'checked_out_by' => $this->users['tu']->id]);

        if ($in) {
            $this->transition->checkIn($handover, ['kebersihan' => true, 'kelengkapan' => $damaged === null], $damaged !== null, $damaged, at: $in);
        }
    }
}
