<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained('rentals')->restrictOnDelete();
            $table->string('type');
            $table->decimal('amount', 12, 2);
            $table->string('method')->default('transfer');
            $table->string('sender_name');
            $table->string('proof_path')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('verified_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_type_check CHECK (type IN ('dp', 'full', 'penalty'))");
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (status IN ('pending', 'verified', 'rejected'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
