<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('address');
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->string('phone');
            $table->string('whatsapp');
            $table->string('instagram')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->jsonb('opening_hours');
            $table->string('bank_name');
            $table->string('bank_account_no');
            $table->string('bank_account_holder');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
            $table->index(['latitude', 'longitude']);
        });

        DB::statement('ALTER TABLE partners ADD CONSTRAINT partners_latitude_check CHECK (latitude >= -90.000000 AND latitude <= 90.000000);');
        DB::statement('ALTER TABLE partners ADD CONSTRAINT partners_longitude_check CHECK (longitude >= -180.000000 AND longitude <= 180.000000);');
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
