<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penalties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained('rentals')->restrictOnDelete();
            $table->string('type');
            $table->decimal('amount', 12, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE penalties ADD CONSTRAINT penalties_type_check CHECK (type IN ('late', 'damage', 'fuel', 'other'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('penalties');
    }
};
