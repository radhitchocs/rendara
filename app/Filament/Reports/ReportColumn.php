<?php

namespace App\Filament\Reports;

/**
 * Satu kolom laporan. Tipe menentukan format di pratinjau, PDF, dan Excel:
 * text, date (Y-m-d), int, decimal (1 desimal), money (Rupiah), percent (angka 0–100), bool (Ya/Tidak).
 */
final readonly class ReportColumn
{
    public function __construct(
        public string $key,
        public string $label,
        public string $type = 'text',
        public int $width = 14,
    ) {}

    public function isNumeric(): bool
    {
        return in_array($this->type, ['int', 'decimal', 'money', 'percent'], true);
    }

    /**
     * @return array{key: string, label: string, type: string, width: int}
     */
    public function toArray(): array
    {
        return ['key' => $this->key, 'label' => $this->label, 'type' => $this->type, 'width' => $this->width];
    }
}
