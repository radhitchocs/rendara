<?php

namespace App\Filament\Imports;

use App\Models\AssetStock;
use App\Models\Room;
use App\Models\Unit;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;

/** Import stok alat berjumlah (CSV); hasil import ditandai terverifikasi. */
class AssetStockImporter extends Importer
{
    protected static ?string $model = AssetStock::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('code')->label('Kode')->requiredMapping()->rules(['required', 'max:40'])->example('HDMI-TU'),
            ImportColumn::make('name')->label('Nama')->requiredMapping()->rules(['required', 'max:255'])->example('Kabel HDMI 5 m'),
            ImportColumn::make('category')->label('Kategori')->requiredMapping()->rules(['required', 'max:40'])->example('Kabel'),
            ImportColumn::make('quantity')->label('Jumlah')->requiredMapping()->numeric()->rules(['required', 'integer', 'min:0'])->example('10'),
            ImportColumn::make('unit_label')->label('Satuan')->rules(['nullable', 'max:20'])->example('buah'),
            ImportColumn::make('unit')->label('Kode unit')->requiredMapping()->rules(['required', 'exists:units,code'])->example('TU-FIK')
                ->fillRecordUsing(fn (AssetStock $record, $state) => $record->unit_id = Unit::where('code', $state)->value('id')),
            ImportColumn::make('room')->label('Kode ruang simpan')->rules(['nullable', 'exists:rooms,code'])->example('GS2-TU')
                ->fillRecordUsing(fn (AssetStock $record, $state) => $record->room_id = $state ? Room::where('code', $state)->value('id') : null),
        ];
    }

    public function resolveRecord(): ?AssetStock
    {
        return AssetStock::firstOrNew(['code' => $this->data['code']]);
    }

    protected function beforeSave(): void
    {
        $this->record->is_verified = true;
        $this->record->unit_label ??= 'buah';
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        return "Import stok selesai: {$import->successful_rows} baris tersimpan".($import->getFailedRowsCount() ? ", {$import->getFailedRowsCount()} gagal." : '.');
    }
}
