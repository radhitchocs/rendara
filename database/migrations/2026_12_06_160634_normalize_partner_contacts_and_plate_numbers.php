<?php

use App\Casts\InstagramHandle;
use App\Casts\PlateNumber;
use App\Casts\WhatsappNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rapikan isian bebas lama: WhatsApp mitra ke format 62…, Instagram ke username tanpa "@",
     * dan plat nomor ke bentuk baku "B 1234 ABC". Plat yang setelah dirapikan sama dengan plat lain
     * dibiarkan apa adanya agar migrasi tidak gagal; admin bisa memperbaikinya lewat form.
     */
    public function up(): void
    {
        DB::table('partners')->select(['id', 'whatsapp', 'instagram'])->orderBy('id')->each(function (object $partner): void {
            DB::table('partners')->where('id', $partner->id)->update([
                'whatsapp' => WhatsappNumber::normalize($partner->whatsapp) ?? $partner->whatsapp,
                'instagram' => InstagramHandle::normalize($partner->instagram),
            ]);
        });

        DB::table('vehicles')->select(['id', 'plate_number'])->orderBy('id')->each(function (object $vehicle): void {
            $plate = PlateNumber::normalize($vehicle->plate_number);

            if ($plate === null || $plate === $vehicle->plate_number) {
                return;
            }

            if (! DB::table('vehicles')->where('plate_number', $plate)->where('id', '!=', $vehicle->id)->exists()) {
                DB::table('vehicles')->where('id', $vehicle->id)->update(['plate_number' => $plate]);
            }
        });
    }

    /**
     * Data yang dirapikan tetap valid untuk kode lama; tidak ada yang perlu dikembalikan.
     */
    public function down(): void
    {
        //
    }
};
