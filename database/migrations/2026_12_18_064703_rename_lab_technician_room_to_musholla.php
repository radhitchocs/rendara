<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Hasil cek lapangan: ruang kecil di ujung Lt. 2 dekat Lab Solusi adalah musholla, bukan ruang teknisi lab.
 * Mengubah data yang sudah ada (kode, nama, jenis, label denah); pada database baru seeder sudah membuat Musholla.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rename(
            from: ['code' => 'GS2-TEKNISI', 'label' => 'Tek.'],
            to: ['code' => 'GS2-MUSHOLLA', 'label' => 'Mus.', 'name' => 'Musholla', 'room_type' => 'lainnya', 'description' => null, 'is_verified' => true],
        );
    }

    public function down(): void
    {
        $this->rename(
            from: ['code' => 'GS2-MUSHOLLA', 'label' => 'Mus.'],
            to: ['code' => 'GS2-TEKNISI', 'label' => 'Tek.', 'name' => 'Ruang Teknisi Lab (belum terverifikasi)', 'room_type' => 'teknis', 'description' => 'Tulisan di denah kurang terbaca.', 'is_verified' => false],
        );
    }

    /**
     * @param  array{code: string, label: string}  $from
     * @param  array{code: string, label: string, name: string, room_type: string, description: ?string, is_verified: bool}  $to
     */
    private function rename(array $from, array $to): void
    {
        $room = DB::table('rooms')->where('code', $from['code'])->first(['id', 'floor_id']);

        if (! $room) {
            return;
        }

        DB::table('rooms')->where('id', $room->id)->update([
            'code' => $to['code'],
            'name' => $to['name'],
            'room_type' => $to['room_type'],
            'description' => $to['description'],
            'is_verified' => $to['is_verified'],
            'updated_at' => now(),
        ]);

        $plan = json_decode(DB::table('floors')->where('id', $room->floor_id)->value('plan_json'), true);
        $plan['rooms'] = array_map(
            fn (array $shape): array => $shape['code'] === $from['code'] ? [...$shape, 'code' => $to['code'], 'label' => $to['label']] : $shape,
            $plan['rooms'],
        );
        DB::table('floors')->where('id', $room->floor_id)->update(['plan_json' => json_encode($plan), 'updated_at' => now()]);
    }
};
