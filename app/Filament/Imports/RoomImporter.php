<?php

namespace App\Filament\Imports;

use App\Models\Facility;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Unit;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;

/**
 * Import data ruang hasil verifikasi lapangan (CSV). Baris dengan kode yang sudah ada diperbarui;
 * semua baris hasil import ditandai is_verified = true.
 * Kolom: code, name, building, floor, room_type, capacity, unit, is_bookable, approval_levels, facilities (kode dipisah ;)
 */
class RoomImporter extends Importer
{
    protected static ?string $model = Room::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('code')->label('Kode ruang')->requiredMapping()->rules(['required', 'max:30'])->example('GS2-101'),
            ImportColumn::make('name')->label('Nama')->requiredMapping()->rules(['required', 'max:255'])->example('R. Kelas 101'),
            ImportColumn::make('building')->label('Kode gedung')->rules(['nullable'])->example('GS2')->fillRecordUsing(fn () => null),
            ImportColumn::make('floor')->label('Lantai')->requiredMapping()->numeric()->rules(['required', 'integer'])->example('1')
                ->fillRecordUsing(function (Room $record, $state, array $data): void {
                    $record->floor_id = Floor::where('number', $state)
                        ->whereHas('building', fn ($q) => $q->where('code', $data['building'] ?? config('sipinjam.default_building')))
                        ->value('id');
                }),
            ImportColumn::make('room_type')->label('Jenis')->requiredMapping()
                ->rules(['required', 'in:kelas,lab,seminar,kantor,perpustakaan,toilet,teknis,lainnya'])->example('kelas'),
            ImportColumn::make('capacity')->label('Kapasitas')->numeric()->rules(['nullable', 'integer', 'min:1'])->example('40'),
            ImportColumn::make('unit')->label('Kode unit pengelola')->rules(['nullable', 'exists:units,code'])->example('TU-FIK')
                ->fillRecordUsing(fn (Room $record, $state) => $record->unit_id = $state ? Unit::where('code', $state)->value('id') : null),
            ImportColumn::make('is_bookable')->label('Bisa dipinjam')->boolean()->rules(['boolean'])->example('ya'),
            ImportColumn::make('approval_levels')->label('Tingkat persetujuan')->numeric()->rules(['nullable', 'in:1,2'])->example('1'),
            ImportColumn::make('facilities')->label('Fasilitas (kode;kode)')->example('proyektor;ac;wifi')->fillRecordUsing(fn () => null),
        ];
    }

    public function resolveRecord(): ?Room
    {
        return Room::firstOrNew(['code' => $this->data['code']]);
    }

    protected function beforeSave(): void
    {
        $this->record->is_verified = true;
        $this->record->approval_levels ??= 1;
    }

    protected function afterSave(): void
    {
        if (filled($this->data['facilities'] ?? null)) {
            $codes = array_filter(array_map('trim', explode(';', $this->data['facilities'])));
            $this->record->facilities()->sync(Facility::whereIn('code', $codes)->pluck('id'));
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        return "Import ruang selesai: {$import->successful_rows} baris tersimpan".($import->getFailedRowsCount() ? ", {$import->getFailedRowsCount()} gagal (unduh daftar gagal)." : '.');
    }
}
