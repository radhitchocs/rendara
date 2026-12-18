<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseSchedule;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Januari 2030: semester uji dengan satu kuliah Senin 07.00–09.30 di R. Kelas 101
    $semester = Semester::create(['name' => 'Uji 2030', 'starts_on' => '2030-01-01', 'ends_on' => '2030-01-31']);
    CourseSchedule::create([
        'semester_id' => $semester->id, 'room_id' => Room::where('code', 'GS2-101')->value('id'),
        'course_name' => 'Basis Data Lanjut', 'day_of_week' => 1, 'starts_at' => '07:00', 'ends_at' => '09:30',
    ]);
});

function bookingForm(array $overrides = []): array
{
    return array_merge([
        'date' => '2030-01-07', 'start' => '10:00', 'end' => '12:00', 'room' => 'GS2-101',
        'participants' => 20, 'purpose' => 'Rapat panitia',
    ], $overrides);
}

test('beranda menampilkan denah tiga lantai Giri Santika II', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Denah Gedung Giri Santika II')
        ->assertSee('Fasilkom Lab (R. 107)')
        ->assertSee('R. Seminar')
        ->assertSee('Lab. Rekayasa dan Bisnis Digital')
        ->assertSeeInOrder(['aria-label="Hari sebelumnya"', 'dn-date-input', 'aria-label="Hari berikutnya"'], false);
});

test('ruang kecil Lt. 2 dekat Lab Solusi adalah Musholla, termasuk pada data lama yang masih Ruang Teknisi', function () {
    $migration = require database_path('migrations/2026_12_18_064703_rename_lab_technician_room_to_musholla.php');
    $migration->down();
    expect(Room::where('code', 'GS2-TEKNISI')->exists())->toBeTrue();

    $migration->up();

    $room = Room::where('code', 'GS2-MUSHOLLA')->firstOrFail();
    expect($room->name)->toBe('Musholla')
        ->and($room->is_bookable)->toBeFalse()
        ->and(collect($room->floor->plan_json['rooms'])->firstWhere('code', 'GS2-MUSHOLLA')['label'])->toBe('Mus.');
    $this->get('/')->assertOk()->assertSee('Musholla')->assertDontSee('Ruang Teknisi');
});

test('tangga denah tidak tertutup ruang, naik di lantai dasar dan turun di lantai atas', function () {
    $response = $this->get('/')->assertOk();
    $html = $response->getContent();

    // Lantai 3 digambar terakhir; tangganya harus setelah (di atas) area Selasar yang menutupi posisinya.
    $response->assertSeeInOrder(['data-code="GS2-SELASAR3"', 'class="dn-stairs"'], false);

    expect(substr_count($html, 'data-direction="up"'))->toBe(1)
        ->and(substr_count($html, 'data-direction="down"'))->toBe(2);
});

test('navigasi HP punya tombol Menu berisi semua tautan utama', function () {
    $this->get(route('guide'))->assertOk()
        ->assertSee('aria-controls="mobile-menu"', false)
        ->assertSeeInOrder(['id="mobile-menu"', 'Denah', 'Ajukan peminjaman', 'Panduan', 'Masuk'], false);
});

test('pembatalan pengajuan memakai dialog konfirmasi, bukan confirm() browser', function () {
    $booking = Booking::where('status', 'diajukan')->whereHas('user', fn ($q) => $q->where('email', 'mahasiswa@sipinjam.test'))->firstOrFail();

    $this->actingAs($booking->user)->get(route('bookings.show', $booking))->assertOk()
        ->assertSee('<dialog', false)
        ->assertSeeInOrder(['Batalkan pengajuan ini?', 'Tidak jadi', 'Ya, batalkan'])
        ->assertDontSee('confirm(', false);
});

test('halaman panduan terbuka tanpa masuk', function () {
    $this->get(route('guide'))->assertOk()->assertSee('Panduan meminjam')->assertSee('Arti warna di denah');
});

test('detail pengajuan dua tingkat menampilkan tahapan Wakil Dekan II', function () {
    $booking = Booking::where('required_levels', 2)->where('status', 'disetujui_1')->firstOrFail();

    $this->actingAs($booking->user)->get(route('bookings.show', $booking))
        ->assertOk()
        ->assertSeeInOrder(['Diajukan', $booking->unit->name, 'Wakil Dekan II', 'Sedang menunggu', 'Disetujui']);
});

test('status lantai pada jam kuliah menandai ruang sebagai sedang kuliah', function () {
    $floor = Floor::where('number', 1)->first();

    $this->getJson(route('api.floors.status', ['floor' => $floor, 'at' => '2030-01-07T08:00:00+07:00']))
        ->assertOk()
        ->assertJsonPath('is_open', true)
        ->assertJsonPath('rooms.GS2-101.status', 'kuliah')
        ->assertJsonPath('rooms.GS2-101.label', 'Basis Data Lanjut')
        ->assertJsonPath('rooms.GS2-DEKAN.status', 'tidak_bisa');

    $this->getJson(route('api.floors.status', ['floor' => $floor, 'at' => '2030-01-07T10:00:00+07:00']))
        ->assertJsonPath('rooms.GS2-101.status', 'tersedia');
});

test('jadwal sehari gedung memuat semua pemakaian ruang dalam satu permintaan', function () {
    $this->getJson(route('api.buildings.day', ['building' => 'GS2', 'date' => '2030-01-07']))
        ->assertOk()
        ->assertJsonPath('date', '2030-01-07')
        ->assertJsonPath('rooms.GS2-101.0.source_type', 'kuliah')
        ->assertJsonPath('rooms.GS2-101.0.label', 'Basis Data Lanjut')
        ->assertJsonPath('rooms.GS2-101.0.starts', '07:00')
        ->assertJsonPath('rooms.GS2-101.0.ends', '09:30')
        ->assertJsonMissingPath('rooms.GS2-102');
});

test('batas login dihitung per akun sehingga pengguna lain dari IP yang sama tetap bisa masuk', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post(route('login'), ['email' => 'mahasiswa@sipinjam.test', 'password' => 'salah']);
    }

    $this->post(route('login'), ['email' => 'mahasiswa@sipinjam.test', 'password' => 'salah'])->assertTooManyRequests();
    $this->post(route('login'), ['email' => 'dosen@sipinjam.test', 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs(User::where('email', 'dosen@sipinjam.test')->first());
});

test('formulir basi (token CSRF habis) kembali ke formulir dengan pesan, tanpa menyimpan kata sandi', function () {
    // Middleware CSRF dilewati saat pengujian, jadi kegagalannya disimulasikan lewat route web.
    Route::post('uji-formulir-basi', fn () => throw new TokenMismatchException)->middleware('web');

    $this->from(route('login'))
        ->post('uji-formulir-basi', ['email' => 'mahasiswa@sipinjam.test', 'password' => 'password'])
        ->assertRedirect(route('login'))
        ->assertSessionHas('error')
        ->assertSessionHasInput('email', 'mahasiswa@sipinjam.test')
        ->assertSessionMissing('_old_input.password');

    $this->postJson('uji-formulir-basi')->assertStatus(419);
});

test('pencarian ruang kosong mengecualikan ruang yang terpakai', function () {
    $codes = $this->getJson(route('api.rooms.available', ['date' => '2030-01-07', 'from' => '08:00', 'to' => '09:00']))
        ->assertOk()->json('codes');

    expect($codes)->not->toContain('GS2-101')->toContain('GS2-102');
});

test('cek ketersediaan memberi alternatif jam dan ruang saat bentrok', function () {
    $this->actingAs(demoUser('mahasiswa'))
        ->getJson(route('api.availability', ['date' => '2030-01-07', 'start' => '08:00', 'end' => '09:00', 'room' => 'GS2-101', 'participants' => 20]))
        ->assertOk()
        ->assertJsonPath('ok', false)
        ->assertJsonPath('conflicts.0.label', 'Basis Data Lanjut')
        ->assertJsonPath('alternatives.times.0.starts', '09:30')
        ->assertJsonCount(4, 'alternatives.rooms');
});

test('peminjam masuk dan mengajukan peminjaman yang tidak bentrok', function () {
    $this->post(route('login'), ['email' => 'mahasiswa@sipinjam.test', 'password' => 'password'])
        ->assertRedirect(route('bookings.index'));

    $response = $this->post(route('bookings.store'), bookingForm());
    $booking = Booking::where('purpose', 'Rapat panitia')->firstOrFail();

    $response->assertRedirect(route('bookings.show', $booking));
    expect($booking->status)->toBe(BookingStatus::Diajukan);

    $this->get(route('bookings.show', $booking))->assertOk()->assertSee('Menunggu persetujuan');
});

test('pengajuan bentrok kembali ke form dengan pesan dari database dan tawaran daftar tunggu', function () {
    $this->actingAs(demoUser('mahasiswa'))
        ->from(route('bookings.create'))
        ->post(route('bookings.store'), bookingForm(['start' => '08:00', 'end' => '10:00']))
        ->assertRedirect(route('bookings.create'))
        ->assertSessionHasErrors(['booking' => 'R. Kelas 101 sudah terpakai (kuliah: "Basis Data Lanjut") pada 07-01-2030 07:00 – 09:30.'])
        ->assertSessionHas('can_waitlist', true);

    expect(Booking::where('purpose', 'Rapat panitia')->exists())->toBeFalse();
});

test('daftar tunggu lewat form lalu naik otomatis saat pemegang slot membatalkan', function () {
    $this->actingAs(demoUser('mahasiswa'))->post(route('bookings.store'), bookingForm(['purpose' => 'Pemegang slot']));
    $holder = Booking::where('purpose', 'Pemegang slot')->first();

    $this->actingAs(demoUser('dosen'))->post(route('bookings.store'), bookingForm(['purpose' => 'Antre', 'waitlist' => 1]));
    $queued = Booking::where('purpose', 'Antre')->first();
    expect($queued->status)->toBe(BookingStatus::Draft);

    $this->actingAs(demoUser('mahasiswa'))->post(route('bookings.cancel', $holder))->assertSessionHas('success');

    expect($queued->refresh()->status)->toBe(BookingStatus::Diajukan);
});

test('peminjam tidak dapat membuka pengajuan milik orang lain (RLS)', function () {
    $this->actingAs(demoUser('mahasiswa'))->post(route('bookings.store'), bookingForm(['purpose' => 'Milik mahasiswa']));
    $booking = Booking::where('purpose', 'Milik mahasiswa')->first();

    $this->actingAs(demoUser('dosen'))->get(route('bookings.show', $booking))->assertNotFound();
});

test('ormawa wajib melampirkan surat permohonan', function () {
    $this->actingAs(demoUser('ormawa'))
        ->post(route('bookings.store'), bookingForm())
        ->assertSessionHasErrors(['letter']);
});

test('pengelola tidak memakai form peminjam', function () {
    $this->actingAs(demoUser('tu'))->post(route('bookings.store'), bookingForm())->assertForbidden();
});

test('endpoint cron menolak tanpa token dan menjalankan pekerjaan dengan token', function () {
    $this->getJson(route('cron.run'))->assertUnauthorized();
    $this->getJson(route('cron.run'), ['Authorization' => 'Bearer testing-cron-token'])
        ->assertOk()->assertJsonPath('success', true);
});
