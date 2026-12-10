<?php

namespace App\Filament\Imports;

use App\Models\Asset;
use App\Models\Room;
use App\Models\Unit;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;

/** Import inventaris alat ber-nomor seri (CSV); hasil import ditandai terverifikasi. */
class AssetImporter extends Importer
{
    protected static ?string $model = Asset::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('code')->label('Kode inventaris')->requiredMapping()->rules(['required', 'max:40'])->example('PRJ-TU-04'),
            ImportColumn::make('name')->label('Nama')->requiredMapping()->rules(['required', 'max:255'])->example('Proyektor Portabel #4'),
            ImportColumn::make('category')->label('Kategori')->requiredMapping()->rules(['required', 'max:40'])->example('Proyektor'),
            ImportColumn::make('brand')->label('Merek')->rules(['nullable', 'max:60'])->example('Epson'),
            ImportColumn::make('serial_number')->label('Nomor seri')->rules(['nullable', 'max:80']),
            ImportColumn::make('unit')->label('Kode unit')->requiredMapping()->rules(['required', 'exists:units,code'])->example('TU-FIK')
                ->fillRecordUsing(fn (Asset $record, $state) => $record->unit_id = Unit::where('code', $state)->value('id')),
            ImportColumn::make('room')->label('Kode ruang simpan')->rules(['nullable', 'exists:rooms,code'])->example('GS2-TU')
                ->fillRecordUsing(fn (Asset $record, $state) => $record->room_id = $state ? Room::where('code', $state)->value('id') : null),
            ImportColumn::make('approval_levels')->label('Tingkat persetujuan')->numeric()->rules(['nullable', 'in:1,2'])->example('1'),
            ImportColumn::make('estimated_value')->label('Perkiraan nilai')->numeric()->rules(['nullable', 'numeric', 'min:0'])->example('6500000'),
        ];
    }

    public function resolveRecord(): ?Asset
    {
        return Asset::firstOrNew(['code' => $this->data['code']]);
    }

    protected function beforeSave(): void
    {
        $this->record->is_verified = true;
        $this->record->approval_levels ??= 1;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        return "Import aset selesai: {$import->successful_rows} baris tersimpan".($import->getFailedRowsCount() ? ", {$import->getFailedRowsCount()} gagal." : '.');
    }
}
