<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Facility;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Gedung Giri Santika II (FIK 2), UPN "Veteran" Jawa Timur — dari papan daftar ruang dan denah
 * evakuasi Lantai 1–3 (foto lapangan). Nama & posisi ruang mengikuti denah; denah digambar ulang
 * dalam koordinat viewBox 1000×440 (sisi atas denah = selatan, mengikuti kompas papan).
 *
 * // TODO: verifikasi lapangan — kapasitas, fasilitas, pengelola, dan beberapa ruang ditandai
 * is_verified = false (lihat docs/data-belum-terverifikasi.md).
 */
class GiriSantika2Seeder extends Seeder
{
    private const FACILITY_SETS = [
        'kelas' => ['proyektor' => 1, 'ac' => 2, 'papan-tulis' => 1, 'wifi' => 1, 'stopkontak' => 6],
        'kelas-mti' => ['smart-tv' => 1, 'ac' => 1, 'papan-tulis' => 1, 'wifi' => 1, 'stopkontak' => 6],
        'lab' => ['komputer' => 40, 'proyektor' => 1, 'ac' => 2, 'papan-tulis' => 1, 'wifi' => 1, 'stopkontak' => 20],
        'seminar' => ['proyektor' => 2, 'sound-system' => 1, 'mikrofon' => 4, 'ac' => 4, 'wifi' => 1, 'stopkontak' => 10],
    ];

    /** Label pendek untuk ruang sempit di denah. */
    private const SHORT_LABELS = [
        'GS2-WC1A' => 'WC', 'GS2-WC1B' => 'WC', 'GS2-WC2A' => 'WC', 'GS2-WC2B' => 'WC', 'GS2-WC3A' => 'WC', 'GS2-WC3B' => 'WC',
        'GS2-TEKNISI' => 'Tek.', 'GS2-KOORPRODI-MTI' => 'Koor. MTI', 'GS2-MTI' => 'Kelas MTI',
    ];

    public function run(): void
    {
        $building = Building::create([
            'code' => 'GS2',
            'name' => 'Gedung Giri Santika II',
            'short_name' => 'FIK 2',
            'address' => 'Kampus UPN "Veteran" Jawa Timur, Rungkut, Surabaya',
            'opens_at' => '07:00',
            'closes_at' => '21:00',
            'is_verified' => true,
        ]);

        $units = Unit::pluck('id', 'code');
        $facilities = Facility::pluck('id', 'code');

        foreach ($this->floors() as $number => $floor) {
            $floorModel = Floor::create([
                'building_id' => $building->id,
                'number' => $number,
                'name' => $floor['name'],
                'plan_json' => [
                    'viewBox' => '0 0 1000 440',
                    'outline' => ['x' => 40, 'y' => 40, 'w' => 920, 'h' => 360],
                    'rooms' => array_map(fn (array $room) => array_filter([
                        'code' => $room['code'], ...$room['shape'], 'door' => $room['door'], 'label' => self::SHORT_LABELS[$room['code']] ?? null,
                    ], fn ($value) => $value !== null), $floor['rooms']),
                    'decor' => $floor['decor'],
                    'compass' => ['x' => 975, 'y' => 410, 'up' => 'S'],
                ],
            ]);

            foreach ($floor['rooms'] as $room) {
                $model = Room::create([
                    'floor_id' => $floorModel->id,
                    'unit_id' => isset($room['unit']) ? $units[$room['unit']] : null,
                    'code' => $room['code'],
                    'name' => $room['name'],
                    'room_type' => $room['type'],
                    'capacity' => $room['capacity'] ?? null,
                    'is_bookable' => $room['bookable'] ?? false,
                    'approval_levels' => $room['levels'] ?? 1,
                    'description' => $room['description'] ?? null,
                    // Nama & posisi ruang dari papan/denah; kapasitas & fasilitas belum diukur di lapangan
                    'is_verified' => false,
                ]);

                foreach (self::FACILITY_SETS[$room['facilities'] ?? ''] ?? [] as $code => $quantity) {
                    $model->facilities()->attach($facilities[$code], ['quantity' => $quantity]);
                }
            }
        }
    }

    /**
     * @return array<int, array{name: string, rooms: array<int, array<string, mixed>>, decor: array<int, array<string, mixed>>}>
     */
    private function floors(): array
    {
        $core = fn (int $toiletHeight, int $stairsHeight) => [
            ['type' => 'stairs', 'x' => 495, 'y' => 40, 'w' => 50, 'h' => $stairsHeight],
        ];

        return [
            1 => [
                'name' => 'Lantai 1',
                'rooms' => [
                    $this->room('GS2-108', 'R. Kelas 108', 'kelas', [40, 40, 190, 140], 'S', unit: 'TU-FIK', capacity: 40),
                    $this->room('GS2-107', 'Fasilkom Lab (R. 107)', 'lab', [230, 40, 190, 140], 'S', unit: 'LAB-FASILKOM', capacity: 40,
                        description: 'Papan daftar ruang menulis "Ruang Kelas 107", denah menulis "Fasilkom Lab". Diasumsikan satu ruang.'),
                    $this->room('GS2-WC1A', 'Toilet Lt. 1 (barat)', 'toilet', [430, 40, 60, 60], 'S'),
                    $this->room('GS2-WC1B', 'Toilet Lt. 1 (timur)', 'toilet', [550, 40, 60, 60], 'S'),
                    $this->room('GS2-PERPUS', 'R. Perpustakaan / Ruang Baca', 'perpustakaan', [620, 40, 170, 140], 'S'),
                    $this->room('GS2-TU', 'R. Tata Usaha', 'kantor', [790, 40, 170, 140], 'S'),
                    $this->room('GS2-102', 'R. Kelas 102', 'kelas', [40, 260, 190, 140], 'N', unit: 'TU-FIK', capacity: 40),
                    $this->room('GS2-101', 'R. Kelas 101', 'kelas', [230, 260, 190, 140], 'N', unit: 'TU-FIK', capacity: 40),
                    $this->room('GS2-WADEK', 'R. Wakil Dekan', 'kantor', [620, 260, 170, 140], 'N'),
                    $this->room('GS2-DEKAN', 'R. Dekan', 'kantor', [790, 260, 170, 140], 'N'),
                ],
                'decor' => [
                    ...$core(60, 135),
                    ['type' => 'corridor', 'x' => 40, 'y' => 180, 'w' => 920, 'h' => 80, 'label' => 'Koridor Lantai 1'],
                    ['type' => 'area', 'x' => 420, 'y' => 260, 'w' => 200, 'h' => 140, 'label' => 'Lobi Lantai 1'],
                    ['type' => 'entrance', 'x' => 480, 'y' => 400, 'w' => 80, 'h' => 14, 'label' => 'Pintu utama'],
                    ['type' => 'text', 'x' => 520, 'y' => 26, 'label' => 'Koridor belakang'],
                    ['type' => 'text', 'x' => 20, 'y' => 220, 'label' => 'FISIP', 'vertical' => true],
                    ['type' => 'text', 'x' => 982, 'y' => 220, 'label' => 'Parkiran FIK', 'vertical' => true],
                ],
            ],
            2 => [
                'name' => 'Lantai 2',
                'rooms' => [
                    $this->room('GS2-LAB-SOLUSI', 'Lab. Solusi', 'lab', [40, 40, 190, 140], 'S', unit: 'LAB-SOLUSI', capacity: 40),
                    $this->room('GS2-LAB-MSI', 'Lab. MSI', 'lab', [230, 40, 190, 140], 'S', unit: 'LAB-MSI', capacity: 40),
                    $this->room('GS2-WC2A', 'Toilet Lt. 2 (barat)', 'toilet', [430, 40, 60, 60], 'S'),
                    $this->room('GS2-WC2B', 'Toilet Lt. 2 (timur)', 'toilet', [550, 40, 60, 60], 'S'),
                    $this->room('GS2-LAB-RBD', 'Lab. Rekayasa dan Bisnis Digital', 'lab', [620, 40, 170, 140], 'S', unit: 'LAB-RBD', capacity: 40,
                        description: 'Papan daftar ruang menulis "Laboratorium Bisnis Digital"; nama mengikuti denah.'),
                    $this->room('GS2-LAB-SAINSDATA', 'Lab. Sains Data', 'lab', [790, 40, 170, 140], 'S', unit: 'LAB-SAINSDATA', capacity: 40),
                    $this->room('GS2-TEKNISI', 'Ruang Teknisi Lab (belum terverifikasi)', 'teknis', [40, 192, 44, 58], 'E',
                        description: 'Tulisan di denah kurang terbaca.'),
                    $this->room('GS2-LAB-SCR', 'Lab. SCR', 'lab', [40, 260, 190, 140], 'N', unit: 'LAB-SCR', capacity: 40),
                    $this->room('GS2-LAB-PPSTI', 'Lab. PPSTI', 'lab', [230, 260, 190, 140], 'N', unit: 'LAB-PPSTI', capacity: 40),
                    $this->room('GS2-LAB-INSYDE', 'Lab. INSYDE', 'lab', [420, 260, 220, 140], 'N', unit: 'LAB-INSYDE', capacity: 45),
                    $this->room('GS2-KOORPRODI-MTI', 'R. Koorprodi MTI', 'kantor', [640, 260, 80, 140], 'N'),
                    $this->room('GS2-MTI', 'R. Kelas MTI', 'kelas', [720, 260, 80, 140], 'N', unit: 'TU-FIK', capacity: 30, facilities: 'kelas-mti'),
                    $this->room('GS2-205', 'R. Kelas 205', 'kelas', [800, 260, 160, 140], 'N', unit: 'TU-FIK', capacity: 40),
                ],
                'decor' => [
                    ...$core(60, 135),
                    ['type' => 'corridor', 'x' => 84, 'y' => 180, 'w' => 876, 'h' => 80, 'label' => 'Koridor Lantai 2'],
                ],
            ],
            3 => [
                'name' => 'Lantai 3',
                'rooms' => [
                    $this->room('GS2-SEMINAR', 'R. Seminar', 'seminar', [40, 40, 280, 360], 'E', unit: 'TU-FIK', capacity: 120, levels: 2, facilities: 'seminar'),
                    $this->room('GS2-SELASAR3', 'Selasar Lt. 3', 'lainnya', [320, 40, 340, 360], 'E',
                        description: 'Area terbuka antara R. Seminar dan tangga; diasumsikan selasar, tidak dipinjamkan.'),
                    $this->room('GS2-WC3A', 'Toilet Lt. 3 (barat)', 'toilet', [430, 40, 60, 70], 'S'),
                    $this->room('GS2-WC3B', 'Toilet Lt. 3 (timur)', 'toilet', [550, 40, 60, 70], 'S'),
                    $this->room('GS2-304', 'R. Kelas 304', 'kelas', [660, 40, 150, 130], 'S', unit: 'TU-FIK', capacity: 40),
                    $this->room('GS2-303', 'R. Kelas 303', 'kelas', [810, 40, 150, 130], 'S', unit: 'TU-FIK', capacity: 40),
                    $this->room('GS2-302', 'R. Kelas 302', 'kelas', [660, 270, 150, 130], 'N', unit: 'TU-FIK', capacity: 40),
                    $this->room('GS2-301', 'R. Kelas 301', 'kelas', [810, 270, 150, 130], 'N', unit: 'TU-FIK', capacity: 40),
                ],
                'decor' => [
                    ...$core(70, 95),
                    ['type' => 'corridor', 'x' => 660, 'y' => 170, 'w' => 300, 'h' => 100, 'label' => 'Koridor kelas'],
                ],
            ],
        ];
    }

    /**
     * @param  array{0: int, 1: int, 2: int, 3: int}  $shape
     * @return array<string, mixed>
     */
    private function room(
        string $code,
        string $name,
        string $type,
        array $shape,
        string $door,
        ?string $unit = null,
        ?int $capacity = null,
        int $levels = 1,
        ?string $facilities = null,
        ?string $description = null,
    ): array {
        $bookable = $unit !== null && $capacity !== null;

        return [
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'shape' => ['x' => $shape[0], 'y' => $shape[1], 'w' => $shape[2], 'h' => $shape[3]],
            'door' => $door,
            'unit' => $unit,
            'capacity' => $capacity,
            'bookable' => $bookable,
            'levels' => $levels,
            'facilities' => $facilities ?? ($bookable ? $type : null),
            'description' => $description,
        ];
    }
}
