<?php

namespace App\Filament\Reports;

use App\Enums\RentalStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Satu laporan = satu function PostgreSQL `fn_report_*`. {@see build()} adalah sumber tunggal
 * untuk JSON pratinjau, PDF (dibuat di browser dari JSON yang sama), pratinjau Excel (`sheet`),
 * dan file .xlsx ({@see ReportExcelWriter} menulis `sheet` yang sama baris demi baris).
 */
abstract class Report
{
    abstract public function key(): string;

    abstract public function title(): string;

    abstract public function description(): string;

    /** Nama function PostgreSQL dengan parameter (p_start date, p_end date, p_partner_id bigint). */
    abstract protected function functionName(): string;

    /**
     * @return array<int, ReportColumn>
     */
    abstract public function columns(): array;

    /**
     * Angka ringkasan di atas tabel.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{label: string, value: int|float|string|null, type: string}>
     */
    abstract protected function summary(array $rows): array;

    /**
     * @return array{
     *     key: string,
     *     title: string,
     *     description: string,
     *     filename: string,
     *     meta: array{period: string, partner: string, generated_at: string},
     *     columns: array<int, array{key: string, label: string, type: string, width: int}>,
     *     rows: array<int, array<string, mixed>>,
     *     summary: array<int, array{label: string, value: int|float|string|null, type: string}>,
     *     sheet: array<int, array{kind: string, cells: array<int, array{v: mixed, t: string}>}>,
     *     widths: array<int, int>
     * }
     */
    public function build(ReportFilters $filters): array
    {
        $rows = $this->rows($filters);
        $summary = $this->summary($rows);
        $meta = [
            'period' => $filters->periodLabel(),
            'partner' => $filters->partnerLabel(),
            'generated_at' => now('Asia/Jakarta')->locale('id')->translatedFormat('j M Y H:i').' WIB',
        ];

        return [
            'key' => $this->key(),
            'title' => $this->title(),
            'description' => $this->description(),
            'filename' => 'laporan-'.Str::slug($this->title()).'-'.$filters->start->toDateString().'_'.$filters->end->toDateString(),
            'meta' => $meta,
            'columns' => array_map(fn (ReportColumn $column): array => $column->toArray(), $this->columns()),
            'rows' => $rows,
            'summary' => $summary,
            'sheet' => $this->sheet($meta, $summary, $rows),
            'widths' => $this->widths($summary),
        ];
    }

    /**
     * Lebar kolom lembar (satuan karakter, sama seperti Excel). Kolom A & B ikut dilebarkan agar label
     * dan nilai ringkasan terbaca — angka yang tidak muat akan tampil "####" di Excel.
     *
     * @param  array<int, array{label: string, value: int|float|string|null, type: string}>  $summary
     * @return array<int, int>
     */
    protected function widths(array $summary): array
    {
        $widths = array_map(fn (ReportColumn $column): int => $column->width, $this->columns());
        $labels = [...array_column($summary, 'label'), 'Periode', 'Mitra', 'Dibuat'];
        $numbers = array_filter($summary, fn (array $item): bool => $item['type'] !== 'text');

        $widths[0] = max($widths[0], ...array_map(fn (string $label): int => mb_strlen($label) + 2, $labels));
        $widths[1] = max($widths[1] ?? 0, ...array_map(
            fn (array $item): int => mb_strlen(number_format((float) $item['value'], $item['type'] === 'decimal' || $item['type'] === 'percent' ? 1 : 0, ',', '.')) + 5,
            $numbers ?: [['value' => 0, 'type' => 'int']],
        ));

        return $widths;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function rows(ReportFilters $filters): array
    {
        $records = DB::select(
            "select * from {$this->functionName()}(?::date, ?::date, ?::bigint)",
            [$filters->start->toDateString(), $filters->end->toDateString(), $filters->partnerId],
        );

        return array_map(fn (object $record): array => $this->mapRow((array) $record), $records);
    }

    /**
     * Susunan lembar Excel: judul, keterangan, ringkasan, header, lalu data. Dipakai apa adanya
     * oleh pratinjau Excel dan penulis .xlsx.
     *
     * @param  array{period: string, partner: string, generated_at: string}  $meta
     * @param  array<int, array{label: string, value: int|float|string|null, type: string}>  $summary
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{kind: string, cells: array<int, array{v: mixed, t: string}>}>
     */
    protected function sheet(array $meta, array $summary, array $rows): array
    {
        $text = fn (mixed $value): array => ['v' => $value, 't' => 'text'];

        $sheet = [
            ['kind' => 'title', 'cells' => [$text('Rendara — Laporan '.$this->title())]],
            ['kind' => 'meta', 'cells' => [$text('Periode'), $text($meta['period'])]],
            ['kind' => 'meta', 'cells' => [$text('Mitra'), $text($meta['partner'])]],
            ['kind' => 'meta', 'cells' => [$text('Dibuat'), $text($meta['generated_at'])]],
            ['kind' => 'blank', 'cells' => []],
        ];

        foreach ($summary as $item) {
            $sheet[] = ['kind' => 'summary', 'cells' => [$text($item['label']), ['v' => $item['value'], 't' => $item['type']]]];
        }

        $sheet[] = ['kind' => 'blank', 'cells' => []];
        $sheet[] = ['kind' => 'header', 'cells' => array_map(fn (ReportColumn $column): array => $text($column->label), $this->columns())];

        foreach ($rows as $row) {
            $sheet[] = [
                'kind' => ($row['is_total'] ?? false) ? 'total' : 'data',
                'cells' => array_map(fn (ReportColumn $column): array => ['v' => $row[$column->key], 't' => $column->type], $this->columns()),
            ];
        }

        return $sheet;
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    protected function mapRow(array $record): array
    {
        $row = [];

        foreach ($this->columns() as $column) {
            $row[$column->key] = $this->cast($column, $record[$column->key] ?? null);
        }

        if (array_key_exists('is_total', $record)) {
            $row['is_total'] = (bool) $record['is_total'];
        }

        return $row;
    }

    protected function cast(ReportColumn $column, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($column->type) {
            'money', 'percent', 'decimal' => round((float) $value, 2),
            'int' => (int) $value,
            'bool' => in_array($value, [true, 't', 'true', 1, '1'], true),
            default => $column->key === 'rental_status'
                ? (RentalStatus::tryFrom((string) $value)?->label() ?? (string) $value)
                : (string) $value,
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function sum(array $rows, string $key): float
    {
        return round(array_sum(array_column($rows, $key)), 2);
    }
}
