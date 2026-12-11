<?php

namespace Database\Seeders;

use App\Models\AcademicCalendarException;
use App\Models\CourseSchedule;
use App\Models\Room;
use App\Models\Semester;
use Illuminate\Database\Seeder;

/**
 * Semester berjalan + jadwal kuliah mingguan contoh agar denah hidup.
 * // TODO: verifikasi lapangan — ganti dengan jadwal resmi prodi lewat import di panel admin.
 * Pola pengisian deterministik (±65% slot terisi), mata kuliah umum Informatika/SI/Sains Data/
 * Bisnis Digital, nama dosen tidak diisi (bukan data asli).
 */
class CourseScheduleSeeder extends Seeder
{
    private const SLOTS = [['07:00', '09:30'], ['09:30', '12:00'], ['13:00', '15:30'], ['15:30', '18:00']];

    private const COURSES = [
        ['IF', 'Informatika', 'Basis Data Lanjut'], ['IF', 'Informatika', 'Pemrograman Web'], ['IF', 'Informatika', 'Struktur Data'],
        ['IF', 'Informatika', 'Kecerdasan Buatan'], ['IF', 'Informatika', 'Jaringan Komputer'], ['IF', 'Informatika', 'Sistem Operasi'],
        ['IF', 'Informatika', 'Rekayasa Perangkat Lunak'], ['IF', 'Informatika', 'Analisis Algoritma'], ['SI', 'Sistem Informasi', 'Interaksi Manusia dan Komputer'],
        ['SI', 'Sistem Informasi', 'Analisis Proses Bisnis'], ['SI', 'Sistem Informasi', 'Manajemen Proyek SI'], ['SI', 'Sistem Informasi', 'Audit Sistem Informasi'],
        ['SD', 'Sains Data', 'Statistika Komputasi'], ['SD', 'Sains Data', 'Pembelajaran Mesin'], ['SD', 'Sains Data', 'Visualisasi Data'],
        ['BD', 'Bisnis Digital', 'Pemasaran Digital'], ['BD', 'Bisnis Digital', 'E-Commerce'], ['IF', 'Informatika', 'Keamanan Informasi'],
    ];

    public function run(): void
    {
        $semester = Semester::create([
            'name' => 'Gasal 2026/2027',
            'starts_on' => '2026-09-07',
            'ends_on' => '2026-12-31',
            'is_active' => true,
        ]);

        // Dibuat sebelum jadwal agar pembentangan langsung melewati tanggal ini
        foreach ([
            ['Ujian Tengah Semester', 'uts', '2026-10-26', '2026-10-30'],
            ['Ujian Akhir Semester', 'uas', '2026-12-14', '2026-12-24'],
            ['Libur Hari Raya Natal', 'libur', '2026-12-25', '2026-12-25'],
        ] as [$name, $kind, $start, $end]) {
            AcademicCalendarException::create([
                'semester_id' => $semester->id, 'name' => $name, 'kind' => $kind, 'starts_on' => $start, 'ends_on' => $end,
            ]);
        }

        $rooms = Room::where('is_bookable', true)->whereIn('room_type', ['kelas', 'lab'])->orderBy('code')->get();
        $counter = 0;

        foreach ($rooms as $roomIndex => $room) {
            foreach (range(1, 5) as $day) {
                foreach (self::SLOTS as $slotIndex => [$start, $end]) {
                    if (($roomIndex + $day * 2 + $slotIndex) % 3 === 0) {
                        continue;
                    }

                    [$code, $program, $course] = self::COURSES[$counter % count(self::COURSES)];
                    $counter++;

                    CourseSchedule::create([
                        'semester_id' => $semester->id,
                        'room_id' => $room->id,
                        'course_code' => $code.str_pad((string) ($counter % 90 + 10), 3, '0', STR_PAD_LEFT),
                        'course_name' => ($room->room_type->value === 'lab' ? 'Praktikum ' : '').$course,
                        'class_name' => chr(65 + $counter % 6),
                        'lecturer' => null,
                        'study_program' => $program,
                        'day_of_week' => $day,
                        'starts_at' => $start,
                        'ends_at' => $end,
                        'is_verified' => false,
                    ]);
                }
            }

            // Kelas MTI (pascasarjana) malam hari Senin–Kamis
            if ($room->code === 'GS2-MTI') {
                foreach (range(1, 4) as $day) {
                    CourseSchedule::create([
                        'semester_id' => $semester->id, 'room_id' => $room->id, 'course_code' => 'MTI'.(500 + $day),
                        'course_name' => ['Metodologi Penelitian', 'Arsitektur Enterprise', 'Tata Kelola TI', 'Analitika Data Lanjut'][$day - 1],
                        'class_name' => 'A', 'study_program' => 'Magister Teknologi Informasi',
                        'day_of_week' => $day, 'starts_at' => '18:00', 'ends_at' => '20:30', 'is_verified' => false,
                    ]);
                }
            }
        }
    }
}
