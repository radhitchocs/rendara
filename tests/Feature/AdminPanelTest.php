<?php

use App\Enums\BookingStatus;
use App\Enums\StatusTone;
use App\Filament\Pages\FloorPlan;
use App\Filament\Pages\Reports;
use App\Filament\Reports\Reports as ReportRegistry;
use App\Filament\Resources\ApprovalResource;
use App\Filament\Resources\ApprovalResource\Pages\ListApprovals;
use App\Filament\Resources\BookingResource;
use App\Filament\Resources\CourseScheduleResource;
use App\Filament\Resources\MaintenanceResource;
use App\Filament\Resources\RoomResource;
use App\Filament\Resources\UserResource;
use App\Models\AcademicCalendarException;
use App\Models\Approval;
use App\Models\Booking;
use App\Models\CourseSchedule;
use App\Models\Room;
use App\Models\Semester;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

test('halaman utama panel terbuka untuk superadmin', function (string $url) {
    $this->actingAs(demoUser('superadmin'))->get($url)->assertOk();
})->with([
    'dasbor' => fn () => '/admin',
    'peminjaman' => fn () => BookingResource::getUrl(),
    'antrean' => fn () => ApprovalResource::getUrl(),
    'denah' => fn () => FloorPlan::getUrl(),
    'laporan' => fn () => Reports::getUrl(),
    'ruang' => fn () => RoomResource::getUrl(),
    'jadwal' => fn () => CourseScheduleResource::getUrl(),
    'perawatan' => fn () => MaintenanceResource::getUrl(),
    'pengguna' => fn () => UserResource::getUrl(),
]);

test('daftar perawatan menampilkan waktu perawatan untuk pengelola unit', function () {
    $this->actingAs(demoUser('tu'))->get(MaintenanceResource::getUrl())->assertOk()->assertSee(' – ', false);
});

test('peminjam tidak bisa masuk panel dan laboran tidak bisa mengelola pengguna', function () {
    $this->actingAs(demoUser('mahasiswa'))->get('/admin')->assertForbidden();
    $this->actingAs(demoUser('laboran'))->get(UserResource::getUrl())->assertForbidden();
});

test('peminjam yang membuka panel diberi penjelasan dan tombol keluar menuju halaman masuk', function () {
    $this->actingAs(demoUser('mahasiswa'))->get('/admin')
        ->assertForbidden()
        ->assertSee('Akun ini tidak punya akses panel pengelola')
        ->assertSee('mahasiswa@sipinjam.test')
        ->assertSee('name="to_login"', false);

    $this->post(route('logout'), ['to_login' => 1])->assertRedirect(route('login'));
    $this->assertGuest();
});

test('pengelola tanpa izin halaman tertentu mendapat pesan akses ditolak umum', function () {
    $this->actingAs(demoUser('laboran'))->get(UserResource::getUrl())
        ->assertForbidden()
        ->assertSee('Anda tidak punya akses ke halaman ini')
        ->assertDontSee('name="to_login"', false);
});

test('antrean persetujuan hanya berisi tingkat dan unit yang menjadi wewenang pengguna', function () {
    $queue = fn (string $user) => tap(demoUser($user), fn ($u) => $this->actingAs($u))
        ? ApprovalResource::actionableQuery(Approval::query())->pluck('booking_id')->all() : [];

    $tuQueue = $queue('tu');
    expect($tuQueue)->not->toBeEmpty()
        ->and(Booking::whereIn('id', $tuQueue)->pluck('unit_id')->unique()->all())->toBe([Unit::where('code', 'TU-FIK')->value('id')])
        ->and($queue('laboran'))->toBeEmpty()
        ->and(Approval::whereIn('booking_id', $queue('pimpinan'))->where('level', 2)->count())->toBe(count($queue('pimpinan')));
});

test('TU menyetujui dari antrean dan status peminjaman berubah oleh trigger', function () {
    $this->actingAs(demoUser('tu'));
    $approval = ApprovalResource::actionableQuery(Approval::query())->whereHas('booking', fn ($q) => $q->where('purpose', 'Rapat koordinasi kepanitiaan'))->firstOrFail();

    Livewire::test(ListApprovals::class)
        ->callTableAction('approve', $approval, data: ['note' => 'Silakan.'])
        ->assertHasNoTableActionErrors();

    expect($approval->booking->refresh()->status)->toBe(BookingStatus::Disetujui);
});

test('laporan untuk laboran/TU selalu terkunci ke unitnya, apa pun unit_id yang dikirim', function (string $report) {
    $other = Unit::where('code', 'LAB-INSYDE')->value('id');

    $this->actingAs(demoUser('tu'))
        ->getJson(route('filament.admin.reports.data', ['report' => $report, 'start' => '2026-12-01', 'end' => '2026-12-31', 'unit_id' => $other]))
        ->assertOk()
        ->assertJsonPath('meta.unit', 'Tata Usaha FIK');
})->with(array_keys(ReportRegistry::all()));

test('file Excel laporan berisi baris yang sama dengan pratinjau', function () {
    $this->actingAs(demoUser('superadmin'));
    $query = ['report' => 'utilisasi-ruang', 'start' => '2026-12-01', 'end' => '2026-12-31'];
    $json = $this->getJson(route('filament.admin.reports.data', $query))->assertOk()->json();

    $path = tempnam(sys_get_temp_dir(), 'report').'.xlsx';
    file_put_contents($path, $this->get(route('filament.admin.reports.excel', $query))->assertOk()->streamedContent());
    $options = new Options;
    $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
    $reader = new Reader($options);
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
        break;
    }
    $reader->close();
    unlink($path);

    expect($rows)->toHaveCount(count($json['sheet']));
    foreach ($json['sheet'] as $index => $line) {
        expect(array_map(fn ($v) => is_numeric($v) ? (float) $v : $v, $rows[$index]))
            ->toEqual(array_map(fn ($cell) => $cell['v'] === null ? '' : (is_numeric($cell['v']) ? (float) $cell['v'] : $cell['v']), $line['cells']));
    }
});

test('panel memakai favicon relatif agar tetap https di production', function () {
    $this->actingAs(demoUser('tu'))->get('/admin')->assertOk()->assertSee('<link rel="icon" href="/favicon.svg" />', false);
});

test('panel menutup sidebar di layar kecil sebelum Alpine berjalan', function () {
    $this->actingAs(demoUser('tu'))->get('/admin')->assertOk()
        ->assertSee('if(window.innerWidth<1024){localStorage.setItem("isOpen","false")}', false);
});

test('warna status berasal dari satu palet untuk situs, denah, dan panel', function () {
    foreach (BookingStatus::cases() as $status) {
        expect(StatusTone::filamentColors())->toHaveKey($status->color());
    }

    $loan = '--tone-dipinjam-fill:'.StatusTone::Dipinjam->colors()['fill'];
    $this->get('/')->assertSee($loan, false);
    $this->actingAs(demoUser('tu'))->get('/admin')->assertSee($loan, false);
    expect(FilamentColor::getColors())->toHaveKey(BookingStatus::Dipinjam->color());
});

test('panel selalu mode terang agar sama dengan situs publik', function () {
    $this->actingAs(demoUser('tu'))->get('/admin')->assertOk()
        ->assertDontSee("localStorage.getItem('theme')", false);
    expect(filament()->getPanel('admin')->hasDarkMode())->toBeFalse();
});

test('panel hanya punya satu halaman masuk: tamu dan yang keluar dari panel diarahkan ke /masuk', function () {
    $this->get('/admin')->assertRedirect(route('login'));
    $this->get('/admin/login')->assertNotFound();

    $this->actingAs(demoUser('tu'))->post(route('filament.admin.auth.logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('filter laporan bawaan mencakup sampai akhir bulan agar peminjaman mendatang ikut terhitung', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-18 10:00', 'Asia/Jakarta'));

    $this->actingAs(demoUser('tu'))->get(Reports::getUrl())->assertOk()
        ->assertSee('\u0022start\u0022:\u00222026-12-01\u0022,\u0022end\u0022:\u00222026-12-31\u0022', false);
});

test('riwayat peminjaman berisi setiap pengajuan unit pengelola beserta ruang dan statusnya', function () {
    $start = now('Asia/Jakarta')->subDays(60)->toDateString();
    $end = now('Asia/Jakarta')->addDays(60)->toDateString();
    $tuUnit = Unit::where('code', 'TU-FIK')->value('id');
    $expected = Booking::with('items.room')->where('unit_id', $tuUnit)
        ->whereRaw("(lower(period) AT TIME ZONE 'Asia/Jakarta')::date BETWEEN ? AND ?", [$start, $end])->get();

    $rows = collect($this->actingAs(demoUser('tu'))
        ->getJson(route('filament.admin.reports.data', ['report' => 'riwayat-peminjaman', 'start' => $start, 'end' => $end]))
        ->assertOk()->json('rows'));

    expect($expected)->not->toBeEmpty()
        ->and($rows->pluck('booking_code')->sort()->values()->all())->toBe($expected->pluck('code')->sort()->values()->all())
        ->and($rows->pluck('unit_name')->unique()->all())->toBe(['Tata Usaha FIK']);

    $booking = $expected->first(fn (Booking $booking) => $booking->items->first()?->room !== null);
    $row = $rows->firstWhere('booking_code', $booking->code);
    expect($row['items'])->toContain($booking->items->first()->room->name)
        ->and($row['status_label'])->toBe($booking->status->label());
});

test('laporan jadwal kuliah menghitung pertemuan tanpa tanggal libur', function () {
    // Januari 2030: kuliah Senin di R. Kelas 101; 14 Januari libur sehingga hanya 3 dari 4 Senin terpakai
    $semester = Semester::create(['name' => 'Uji 2030', 'starts_on' => '2030-01-01', 'ends_on' => '2030-01-31']);
    AcademicCalendarException::create(['semester_id' => $semester->id, 'name' => 'Libur uji', 'kind' => 'libur', 'starts_on' => '2030-01-14', 'ends_on' => '2030-01-14', 'blocks_courses' => true]);
    CourseSchedule::create([
        'semester_id' => $semester->id, 'room_id' => Room::where('code', 'GS2-101')->value('id'),
        'course_name' => 'Basis Data Lanjut', 'day_of_week' => 1, 'starts_at' => '07:00', 'ends_at' => '09:30',
    ]);

    $json = $this->actingAs(demoUser('tu'))
        ->getJson(route('filament.admin.reports.data', ['report' => 'jadwal-kuliah', 'start' => '2030-01-01', 'end' => '2030-01-31']))
        ->assertOk()->json();

    expect($json['rows'])->toHaveCount(1)
        ->and($json['rows'][0])->toMatchArray(['day_name' => 'Senin', 'time_range' => '07.00–09.30', 'room_name' => 'R. Kelas 101', 'weekly_hours' => 2.5, 'sessions' => 3]);
});

test('tombol penyegaran laporan memakai bahasa pengguna', function () {
    $this->actingAs(demoUser('tu'))->get(Reports::getUrl())->assertOk()
        ->assertSee('Perbarui data')
        ->assertDontSee('refresh materialized view');
});
