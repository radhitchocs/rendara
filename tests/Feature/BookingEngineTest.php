<?php

use App\Actions\SubmitBooking;
use App\Actions\TransitionBooking;
use App\Enums\ApprovalDecision;
use App\Enums\BookingStatus;
use App\Exceptions\BookingRejected;
use App\Models\AcademicCalendarException;
use App\Models\AssetStock;
use App\Models\Booking;
use App\Models\CourseSchedule;
use App\Models\Occupancy;
use App\Models\PenaltyPoint;
use App\Models\Room;
use App\Models\Semester;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/*
 * Semua skenario memakai Januari 2030 (semester uji tersendiri) supaya tidak bergantung tanggal hari ini.
 * 7 Jan 2030 = Senin.
 */
beforeEach(function () {
    $this->semester = Semester::create(['name' => 'Uji 2030', 'starts_on' => '2030-01-01', 'ends_on' => '2030-01-31']);
    $this->room101 = Room::where('code', 'GS2-101')->first();
    CourseSchedule::create([
        'semester_id' => $this->semester->id, 'room_id' => $this->room101->id, 'course_name' => 'Basis Data Lanjut',
        'class_name' => 'A', 'day_of_week' => 1, 'starts_at' => '07:00', 'ends_at' => '09:30',
    ]);
    $this->submit = app(SubmitBooking::class);
    $this->transition = app(TransitionBooking::class);
});

function at(string $date, string $time): CarbonImmutable
{
    return CarbonImmutable::parse("{$date} {$time}", 'Asia/Jakarta');
}

function bookingData(array $items, string $date, string $start, string $end, int $participants = 10): array
{
    return ['purpose' => 'Uji', 'participants' => $participants, 'start' => at($date, $start), 'end' => at($date, $end), 'items' => $items];
}

test('jadwal kuliah mingguan dibentangkan ke slot nyata dengan generate_series', function () {
    // Januari 2030 punya 4 hari Senin (7, 14, 21, 28)
    expect(Occupancy::where('source_type', 'kuliah')->where('resource_key', 'room:'.$this->room101->id)
        ->whereRaw("lower(period) >= '2030-01-01'")->count())->toBe(4);
});

test('pengajuan yang bentrok dengan jadwal kuliah ditolak oleh database', function () {
    expect(fn () => $this->submit->handle(demoUser('mahasiswa'), bookingData([roomItem('GS2-101')], '2030-01-07', '08:00', '10:00')))
        ->toThrow(fn (BookingRejected $e) => expect($e->reason)->toBe('bentrok')
            ->and($e->getMessage())->toContain('R. Kelas 101')->toContain('Basis Data Lanjut'));
});

test('pengajuan di luar jam kuliah berhasil dan mengunci slot untuk pengajuan lain', function () {
    $booking = $this->submit->handle(demoUser('mahasiswa'), bookingData([roomItem('GS2-101')], '2030-01-07', '09:30', '11:00'));

    expect($booking->status)->toBe(BookingStatus::Diajukan)
        ->and($booking->approvals)->toHaveCount(1)
        ->and(Occupancy::where('booking_id', $booking->id)->value('state'))->toBe('menunggu');

    expect(fn () => $this->submit->handle(demoUser('dosen'), bookingData([roomItem('GS2-101')], '2030-01-07', '10:30', '12:00')))
        ->toThrow(BookingRejected::class);
});

test('hari libur di kalender akademik membuka slot kuliah', function () {
    AcademicCalendarException::create([
        'semester_id' => $this->semester->id, 'name' => 'Libur uji', 'kind' => 'libur', 'starts_on' => '2030-01-14', 'ends_on' => '2030-01-14',
    ]);

    $booking = $this->submit->handle(demoUser('mahasiswa'), bookingData([roomItem('GS2-101')], '2030-01-14', '07:00', '09:00'));

    expect($booking->status)->toBe(BookingStatus::Diajukan);
});

test('stok alat berjumlah tidak bisa dipinjam melebihi persediaan pada jam yang beririsan', function () {
    $hdmi = AssetStock::where('code', 'HDMI-TU')->first();
    $stock = fn (int $qty) => [['type' => 'stok', 'id' => $hdmi->id, 'quantity' => $qty]];

    $this->submit->handle(demoUser('mahasiswa'), bookingData($stock(8), '2030-01-08', '08:00', '10:00'));

    expect(fn () => $this->submit->handle(demoUser('dosen'), bookingData($stock(3), '2030-01-08', '09:00', '11:00')))
        ->toThrow(fn (BookingRejected $e) => expect($e->reason)->toBe('stok')->and($e->getMessage())->toContain('tersisa 2'));

    expect($this->submit->handle(demoUser('dosen'), bookingData($stock(3), '2030-01-08', '10:00', '12:00'))->status)
        ->toBe(BookingStatus::Diajukan);
});

test('daftar tunggu naik otomatis saat pengajuan yang memegang slot dibatalkan', function () {
    $first = $this->submit->handle(demoUser('mahasiswa'), bookingData([roomItem('GS2-205')], '2030-01-08', '18:00', '20:00'));
    $queued = $this->submit->handle(demoUser('dosen'), bookingData([roomItem('GS2-205')], '2030-01-08', '19:00', '20:00'), waitlist: true);

    expect($queued->status)->toBe(BookingStatus::Draft);

    $this->transition->cancel($first, 'Batal');

    expect($queued->refresh()->status)->toBe(BookingStatus::Diajukan)
        ->and($queued->waitlist->status)->toBe('dinaikkan')
        ->and(Occupancy::where('booking_id', $queued->id)->exists())->toBeTrue();
});

test('poin sanksi melewati ambang memblokir akun dan pengajuan barunya ditolak', function () {
    $user = demoUser('mahasiswa2'); // 8 poin dari seeder

    PenaltyPoint::create(['user_id' => $user->id, 'reason' => 'terlambat', 'points' => 3]);

    expect($user->refresh()->isBlocked())->toBeTrue();
    expect(fn () => $this->submit->handle($user, bookingData([roomItem('GS2-205')], '2030-01-09', '18:00', '20:00')))
        ->toThrow(fn (BookingRejected $e) => expect($e->reason)->toBe('diblokir'));
});

test('jumlah peserta tidak boleh melebihi kapasitas ruang', function () {
    expect(fn () => $this->submit->handle(demoUser('ormawa'), bookingData([roomItem('GS2-205')], '2030-01-09', '18:00', '20:00', participants: 500)))
        ->toThrow(fn (BookingRejected $e) => expect($e->reason)->toBe('kapasitas'));
});

test('peminjaman di luar jam operasional 07.00–21.00 ditolak CHECK constraint', function () {
    expect(fn () => $this->submit->handle(demoUser('ormawa'), bookingData([roomItem('GS2-205')], '2030-01-09', '20:00', '22:00')))
        ->toThrow(fn (BookingRejected $e) => expect($e->reason)->toBe('jam'));
});

test('satu pengajuan hanya untuk satu unit pengelola', function () {
    $items = [roomItem('GS2-205'), roomItem('GS2-LAB-INSYDE')];

    expect(fn () => $this->submit->handle(demoUser('mahasiswa'), bookingData($items, '2030-01-09', '18:00', '20:00')))
        ->toThrow(fn (BookingRejected $e) => expect($e->reason)->toBe('unit'));
});

test('transisi status yang tidak sah ditolak trigger', function () {
    $done = Booking::where('status', 'selesai')->first();

    expect(fn () => DB::transaction(fn () => $done->update(['status' => BookingStatus::Diajukan])))
        ->toThrow(QueryException::class, 'tidak dapat diubah');
});

test('persetujuan bertingkat: tingkat 2 menunggu tingkat 1, lalu pimpinan menyetujui', function () {
    $booking = $this->submit->handle(demoUser('ormawa'), bookingData([roomItem('GS2-SEMINAR')], '2030-01-10', '08:00', '12:00', participants: 100));
    [$levelOne, $levelTwo] = $booking->approvals;

    expect($booking->required_levels)->toBe(2);
    expect(fn () => $this->transition->decide($levelTwo, ApprovalDecision::Disetujui))
        ->toThrow(fn (BookingRejected $e) => expect($e->getMessage())->toContain('tingkat 1'));

    asDatabaseUser(demoUser('tu'), fn () => $this->transition->decide($levelOne, ApprovalDecision::Disetujui));
    expect($booking->refresh()->status)->toBe(BookingStatus::Disetujui1);

    expect(fn () => asDatabaseUser(demoUser('tu'), fn () => $this->transition->decide($levelTwo->refresh(), ApprovalDecision::Disetujui)))
        ->toThrow(fn (BookingRejected $e) => expect($e->reason)->toBe('wewenang'));

    asDatabaseUser(demoUser('pimpinan'), fn () => $this->transition->decide($levelTwo->refresh(), ApprovalDecision::Disetujui));
    expect($booking->refresh()->status)->toBe(BookingStatus::Disetujui);
});

test('RLS: tiap pengguna hanya melihat peminjaman yang menjadi haknya', function () {
    $count = fn (?User $user) => asDatabaseUser($user, fn () => Booking::count());
    $total = Booking::count();
    $sainsData = Booking::whereHas('unit', fn ($q) => $q->where('code', 'LAB-SAINSDATA'))->count();
    $own = Booking::where('user_id', demoUser('mahasiswa')->id)->count();

    expect($count(demoUser('pimpinan')))->toBe($total)
        ->and($count(demoUser('laboran.sainsdata')))->toBe($sainsData)
        ->and($count(demoUser('mahasiswa')))->toBe($own)
        ->and($count(null))->toBe(0);
});

test('RLS: katalog ruang terbuka untuk dibaca, tetapi hanya bisa diubah unit pengelolanya', function () {
    $laboran = demoUser('laboran');

    $result = asDatabaseUser($laboran, fn () => [
        'visible' => Room::count(),
        'own' => Room::where('code', 'GS2-LAB-INSYDE')->update(['capacity' => 44]),
        'other' => Room::where('code', 'GS2-205')->update(['capacity' => 10]),
    ]);

    expect($result['visible'])->toBe(Room::count())
        ->and($result['own'])->toBe(1)
        ->and($result['other'])->toBe(0)
        ->and(Room::where('code', 'GS2-205')->value('capacity'))->toBe(40);
});
