<?php

namespace App\Filament\Imports;

use App\Models\CourseSchedule;
use App\Models\Room;
use App\Models\Semester;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;

/**
 * Import jadwal kuliah resmi (CSV). Setiap baris dibentangkan database ke slot mingguan; baris
 * yang bentrok dengan pemakaian lain gagal dan tercatat di daftar baris gagal.
 */
class CourseScheduleImporter extends Importer
{
    protected static ?string $model = CourseSchedule::class;

    private const DAYS = ['senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4, 'jumat' => 5, "jum'at" => 5, 'sabtu' => 6, 'minggu' => 7];

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('room')->label('Kode ruang')->requiredMapping()->rules(['required', 'exists:rooms,code'])->example('GS2-101')
                ->fillRecordUsing(fn (CourseSchedule $record, $state) => $record->room_id = Room::where('code', $state)->value('id')),
            ImportColumn::make('day')->label('Hari')->requiredMapping()->rules(['required'])->example('Senin')
                ->fillRecordUsing(fn (CourseSchedule $record, $state) => $record->day_of_week = is_numeric($state) ? (int) $state : (self::DAYS[strtolower(trim($state))] ?? 0)),
            ImportColumn::make('starts_at')->label('Mulai (HH:MM)')->requiredMapping()->rules(['required', 'date_format:H:i'])->example('07:00'),
            ImportColumn::make('ends_at')->label('Selesai (HH:MM)')->requiredMapping()->rules(['required', 'date_format:H:i'])->example('09:30'),
            ImportColumn::make('course_code')->label('Kode MK')->rules(['nullable', 'max:20'])->example('IF123'),
            ImportColumn::make('course_name')->label('Mata kuliah')->requiredMapping()->rules(['required', 'max:255'])->example('Basis Data Lanjut'),
            ImportColumn::make('class_name')->label('Kelas')->rules(['nullable', 'max:20'])->example('A'),
            ImportColumn::make('lecturer')->label('Dosen')->rules(['nullable', 'max:255']),
            ImportColumn::make('study_program')->label('Prodi')->rules(['nullable', 'max:60'])->example('Informatika'),
        ];
    }

    public function resolveRecord(): ?CourseSchedule
    {
        return new CourseSchedule;
    }

    protected function beforeSave(): void
    {
        $this->record->semester_id = Semester::active()?->id;
        $this->record->is_verified = true;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        return "Import jadwal selesai: {$import->successful_rows} baris tersimpan".($import->getFailedRowsCount() ? ", {$import->getFailedRowsCount()} gagal (bentrok/data tidak valid)." : '.');
    }
}
