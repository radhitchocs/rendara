<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_categories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('car');
            $table->string('name');
            $table->string('slug');
            $table->timestamps();

            $table->unique(['type', 'slug']);
        });

        DB::statement("ALTER TABLE vehicle_categories ADD CONSTRAINT vehicle_categories_type_check CHECK (type IN ('car', 'motorcycle'));");
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_categories');
    }
};
