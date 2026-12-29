<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ac_meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('billing_month', 20); // e.g. 2026-12
            $table->decimal('prev_reading', 10, 2)->default(0);
            $table->decimal('curr_reading', 10, 2)->default(0);
            $table->decimal('units', 10, 2)->default(0);
            $table->decimal('rate_per_unit', 8, 2)->default(11);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->integer('resident_count')->default(1);
            $table->decimal('per_person_amount', 10, 2)->default(0);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->decimal('pending_amount', 10, 2)->default(0);
            $table->string('status', 20)->default('PENDING'); // PENDING, PARTIAL, PAID
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ac_meter_readings');
    }
};
