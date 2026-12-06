<?php

use App\Casts\OpeningHours;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rapikan jam operasional yang diisi lewat form bebas lama ("Senin" => "24 jam",
     * "08.00 - 20.00", ...) ke bentuk standar tujuh hari.
     */
    public function up(): void
    {
        DB::table('partners')
            ->select(['id', 'opening_hours'])
            ->orderBy('id')
            ->each(function (object $partner): void {
                DB::table('partners')
                    ->where('id', $partner->id)
                    ->update(['opening_hours' => json_encode(OpeningHours::normalize($partner->opening_hours), JSON_THROW_ON_ERROR)]);
            });
    }

    /**
     * Bentuk standar tetap terbaca oleh kode lama untuk hari buka; tidak ada yang perlu dikembalikan.
     */
    public function down(): void
    {
        //
    }
};
