<?php

namespace App\Filament\Reports;

use Carbon\CarbonImmutable;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Menulis `sheet` hasil {@see Report::build()} ke .xlsx baris demi baris (OpenSpout, hemat memori).
 * Isi sel sama persis dengan pratinjau Excel; hanya format angka/tanggal yang diterapkan Excel.
 */
final class ReportExcelWriter
{
    /** Format angka Excel per tipe kolom. */
    private const FORMATS = [
        'money' => '"Rp"#,##0',
        'int' => '#,##0',
        'decimal' => '#,##0.0',
        'percent' => '0.0"%"',
        'date' => 'dd/mm/yyyy',
    ];

    /**
     * @param  array{title: string, widths: array<int, int>, sheet: array<int, array{kind: string, cells: array<int, array{v: mixed, t: string}>}>}  $report
     */
    public function write(array $report, string $path): void
    {
        $writer = new Writer;
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName(mb_substr(str_replace(['/', '\\', '?', '*', '[', ']', ':'], ' ', $report['title']), 0, 31));

        foreach ($report['widths'] as $index => $width) {
            $sheet->setColumnWidth($width, $index + 1);
        }

        $headerRow = null;

        foreach ($report['sheet'] as $number => $line) {
            if ($line['kind'] === 'header') {
                $headerRow = $number + 1;
            }

            $writer->addRow(new Row(array_map(
                fn (array $cell, int $position): Cell => $this->cell($cell, $line['kind'], $position),
                $line['cells'],
                array_keys($line['cells']),
            )));
        }

        if ($headerRow !== null) {
            $sheet->setSheetView((new SheetView)->setFreezeRow($headerRow + 1));
        }

        $writer->close();
    }

    /**
     * @param  array{v: mixed, t: string}  $cell
     */
    private function cell(array $cell, string $kind, int $position): Cell
    {
        $style = new Style;
        $value = $cell['v'];

        match ($kind) {
            'title' => $style->setFontBold()->setFontSize(14),
            'meta' => $position === 0 ? $style->setFontBold() : null,
            'summary' => $position === 1 ? $style->setFontBold() : null,
            'header' => $style->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('171717'),
            'total' => $style->setFontBold()->setBackgroundColor('F5F5F5'),
            default => null,
        };

        if (isset(self::FORMATS[$cell['t']]) && $value !== null) {
            $style->setFormat(self::FORMATS[$cell['t']]);
        }

        if (in_array($cell['t'], ['money', 'int', 'decimal', 'percent'], true)) {
            $style->setCellAlignment(CellAlignment::RIGHT);
        }

        $value = match (true) {
            $value === null => null,
            $cell['t'] === 'date' => CarbonImmutable::createFromFormat('!Y-m-d', $value),
            $cell['t'] === 'bool' => $value ? 'Ya' : 'Tidak',
            default => $value,
        };

        return Cell::fromValue($value, $style);
    }
}
