<?php

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\PenaltyType;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Enums\VehicleType;
use App\Filament\Pages\Reports;
use App\Filament\Reports\Reports as ReportRegistry;
use App\Models\Customer;
use App\Models\Maintenance;
use App\Models\Partner;
use App\Models\Payment;
use App\Models\Penalty;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

/*
 * Periode uji 1–10 Okt 2026 (10 hari). Semua waktu 05:00 UTC = 12:00 WIB agar tanggalnya sama di kedua zona.
 *  Alfa: A1 disewa 2–4 Okt (selesai, Rp900.000, dibayar DP 1 Okt + lunas 5 Okt, denda telat Rp150.000,
 *        perawatan 6–7 Okt Rp500.000); A2 disewa 9–12 Okt (terkonfirmasi, Rp1.200.000, DP Rp400.000 8 Okt).
 *  Beta: B1 batal 3 Okt; B1 disewa 6–7 Okt (selesai, Rp400.000 lunas 6 Okt).
 */
beforeEach(function () {
    $this->alfa = Partner::factory()->create(['name' => 'Alfa Rent']);
    $this->beta = Partner::factory()->create(['name' => 'Beta Rent']);
    $category = VehicleCategory::factory()->create(['type' => VehicleType::Car]);
    $customer = Customer::factory()->create();

    $vehicle = fn (Partner $partner, string $plate, int $rate) => Vehicle::factory()->create([
        'partner_id' => $partner->id, 'category_id' => $category->id, 'plate_number' => $plate, 'daily_rate' => $rate,
    ]);
    $this->a1 = $vehicle($this->alfa, 'L 1 AA', 300000);
    $this->a2 = $vehicle($this->alfa, 'L 2 AA', 300000);
    $this->b1 = $vehicle($this->beta, 'L 1 BB', 200000);

    $rental = function (Vehicle $vehicle, string $start, string $end, RentalStatus $status, string $createdOn, int $total) use ($customer): Rental {
        $rental = Rental::factory()->make([
            'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id, 'driver_id' => null,
            'start_date' => $start, 'end_date' => $end, 'status' => $status,
            'daily_rate_snapshot' => $vehicle->daily_rate, 'driver_fee_snapshot' => 0, 'total_amount' => $total,
        ]);
        $rental->created_at = "{$createdOn} 05:00:00";
        $rental->save();

        return $rental;
    };
    $paid = fn (Rental $rental, PaymentType $type, int $amount, string $on) => Payment::factory()->create([
        'rental_id' => $rental->id, 'type' => $type, 'amount' => $amount,
        'status' => PaymentStatus::Verified, 'verified_at' => "{$on} 05:00:00",
    ]);

    $a1Rental = $rental($this->a1, '2026-10-02', '2026-10-04', RentalStatus::Completed, '2026-10-01', 900000);
    $paid($a1Rental, PaymentType::Dp, 300000, '2026-10-01');
    $paid($a1Rental, PaymentType::Full, 600000, '2026-10-05');
    $penalty = new Penalty(['rental_id' => $a1Rental->id, 'type' => PenaltyType::Late, 'amount' => 150000]);
    $penalty->created_at = '2026-10-05 05:00:00';
    $penalty->save();
    Maintenance::factory()->create(['vehicle_id' => $this->a1->id, 'cost' => 500000, 'started_at' => '2026-10-06', 'finished_at' => '2026-10-07']);

    $a2Rental = $rental($this->a2, '2026-10-09', '2026-10-12', RentalStatus::Confirmed, '2026-10-08', 1200000);
    $paid($a2Rental, PaymentType::Dp, 400000, '2026-10-08');

    $rental($this->b1, '2026-10-03', '2026-10-03', RentalStatus::Cancelled, '2026-10-02', 200000);
    $b1Rental = $rental($this->b1, '2026-10-06', '2026-10-07', RentalStatus::Completed, '2026-10-05', 400000);
    $paid($b1Rental, PaymentType::Full, 400000, '2026-10-06');

    $this->admin = User::factory()->create(['role' => Role::Admin]);
    $this->alfaUser = User::factory()->partner($this->alfa)->create();
    $this->period = ['start' => '2026-10-01', 'end' => '2026-10-10'];
});

function reportData(string $report, array $query, ?User $user = null): array
{
    return test()->actingAs($user ?? test()->admin)
        ->getJson(route('filament.admin.reports.data', ['report' => $report, ...$query]))
        ->assertOk()
        ->json();
}

test('revenue report sums verified payments per day with a running total', function () {
    $report = reportData('pendapatan', $this->period);

    expect(collect($report['rows'])->map(fn ($row) => [$row['paid_on'], $row['partner_name'], $row['revenue_total'], $row['running_total']])->all())->toBe([
        ['2026-10-01', 'Alfa Rent', 300000, 300000],
        ['2026-10-05', 'Alfa Rent', 600000, 900000],
        ['2026-10-06', 'Beta Rent', 400000, 1300000],
        ['2026-10-08', 'Alfa Rent', 400000, 1700000],
    ])->and($report['summary'][0])->toBe(['label' => 'Total pendapatan', 'value' => 1700000, 'type' => 'money']);
});

test('fleet utilization counts only overlapping days of used rentals and ranks vehicles', function () {
    $rows = collect(reportData('utilisasi', $this->period)['rows'])->keyBy('plate_number');

    expect($rows['L 1 AA'])->toMatchArray(['utilization_rank' => 1, 'rented_days' => 3, 'maintenance_days' => 2, 'idle_days' => 5, 'utilization_pct' => 30, 'rental_value' => 900000])
        ->and($rows['L 2 AA'])->toMatchArray(['utilization_rank' => 2, 'rented_days' => 2, 'utilization_pct' => 20])
        ->and($rows['L 1 BB'])->toMatchArray(['utilization_rank' => 3, 'rented_days' => 2]);
});

test('receivables list used rentals that still have a balance, including penalties', function () {
    $rows = collect(reportData('piutang', $this->period)['rows'])->keyBy('balance_due');

    expect($rows)->toHaveCount(2)
        ->and($rows[800000])->toMatchArray(['bill_amount' => 1200000, 'paid_amount' => 400000, 'rental_status' => 'Terkonfirmasi'])
        ->and($rows[150000])->toMatchArray(['penalty_amount' => 150000, 'rental_status' => 'Selesai']);
});

test('penalties and maintenance report closes with gross profit per vehicle', function () {
    $a1 = collect(reportData('denda-perawatan', $this->period)['rows'])->firstWhere('plate_number', 'L 1 AA');

    expect($a1)->toMatchArray([
        'late_amount' => 150000, 'penalty_total' => 150000, 'maintenance_jobs' => 1, 'maintenance_cost' => 500000,
        'maintenance_days' => 2, 'revenue_total' => 900000, 'gross_profit' => 400000,
    ]);
});

test('partner performance adds a total row with grouping sets', function () {
    $rows = collect(reportData('kinerja-mitra', $this->period)['rows'])->keyBy('partner_name');

    expect($rows['Alfa Rent'])->toMatchArray(['fleet_size' => 2, 'bookings' => 2, 'cancelled' => 0, 'revenue_total' => 1300000, 'utilization_pct' => 25, 'is_total' => false])
        ->and($rows['Beta Rent'])->toMatchArray(['bookings' => 2, 'cancelled' => 1, 'cancel_rate_pct' => 50, 'revenue_total' => 400000])
        ->and($rows['TOTAL'])->toMatchArray(['fleet_size' => 3, 'bookings' => 4, 'cancelled' => 1, 'cancel_rate_pct' => 25, 'revenue_total' => 1700000, 'utilization_pct' => 23.3, 'is_total' => true]);
});

test('partner accounts only ever receive their own data, whatever partner_id they send', function (string $report) {
    $own = reportData($report, [...$this->period, 'partner_id' => $this->alfa->id], $this->admin);
    $forced = reportData($report, [...$this->period, 'partner_id' => $this->beta->id], $this->alfaUser);

    expect($forced['rows'])->toBe($own['rows'])
        ->and($forced['meta']['partner'])->toBe('Alfa Rent')
        ->and(collect($forced['rows'])->pluck('partner_name')->filter()->unique()->values()->all())->not->toContain('Beta Rent');
})->with(array_keys(ReportRegistry::all()));

test('the Excel file contains exactly the rows shown in the previews', function (string $report) {
    $json = reportData($report, $this->period);

    $response = $this->actingAs($this->admin)->get(route('filament.admin.reports.excel', ['report' => $report, ...$this->period]));
    $response->assertOk()->assertDownload($json['filename'].'.xlsx');

    $path = tempnam(sys_get_temp_dir(), 'report').'.xlsx';
    file_put_contents($path, $response->streamedContent());

    $options = new Options;
    $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
    $reader = new Reader($options);
    $reader->open($path);
    $excelRows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $excelRows[] = array_map(fn ($value) => $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value, $row->toArray());
        }
        break;
    }
    $reader->close();
    unlink($path);

    $expected = array_map(fn (array $line) => array_map(fn (array $cell) => match (true) {
        $cell['t'] === 'bool' => $cell['v'] ? 'Ya' : 'Tidak',
        $cell['v'] === null => '',
        default => $cell['v'],
    }, $line['cells']), $json['sheet']);

    expect($excelRows)->toHaveCount(count($expected));
    foreach ($expected as $index => $cells) {
        expect(array_map(fn ($value) => is_numeric($value) ? (float) $value : $value, $excelRows[$index]))
            ->toEqual(array_map(fn ($value) => is_numeric($value) ? (float) $value : $value, $cells));
    }
})->with(array_keys(ReportRegistry::all()));

test('partner accounts get their own data in the Excel file too', function () {
    $response = $this->actingAs($this->alfaUser)
        ->get(route('filament.admin.reports.excel', ['report' => 'pendapatan', ...$this->period, 'partner_id' => $this->beta->id]));

    $path = tempnam(sys_get_temp_dir(), 'report').'.xlsx';
    file_put_contents($path, $response->streamedContent());
    $reader = new Reader;
    $reader->open($path);
    $cells = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $cells = [...$cells, ...$row->toArray()];
        }
    }
    $reader->close();
    unlink($path);

    expect($cells)->toContain('Alfa Rent')->not->toContain('Beta Rent');
});

test('invalid periods and unknown reports are rejected', function () {
    $this->actingAs($this->admin);

    $this->getJson(route('filament.admin.reports.data', ['report' => 'pendapatan', 'start' => '2026-10-10', 'end' => '2026-10-01']))
        ->assertUnprocessable()->assertJsonValidationErrors('end');
    $this->getJson(route('filament.admin.reports.data', ['report' => 'pendapatan', 'start' => '2025-01-01', 'end' => '2026-10-01']))
        ->assertUnprocessable()->assertJsonValidationErrors('end');
    $this->getJson(route('filament.admin.reports.data', ['report' => 'tidak-ada', ...$this->period]))->assertNotFound();
});

test('guests cannot read report data', function () {
    $this->get(route('filament.admin.reports.data', ['report' => 'pendapatan', ...$this->period]))
        ->assertRedirect(route('filament.admin.auth.login'));
});

test('report page shows every report and hides the partner picker from partner accounts', function () {
    $this->actingAs($this->admin)->get(Reports::getUrl())
        ->assertOk()
        ->assertSee(['Pendapatan', 'Transaksi Sewa', 'Piutang', 'Utilisasi Armada', 'Denda &amp; Perawatan', 'Kinerja Mitra'], false)
        ->assertSee('Semua mitra');

    $this->actingAs($this->alfaUser)->get(Reports::getUrl())
        ->assertOk()
        ->assertDontSee('Semua mitra')
        ->assertSee('Alfa Rent');
});
