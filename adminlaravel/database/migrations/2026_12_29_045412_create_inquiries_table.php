<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('prospect_name');
            $table->string('phone', 20);
            $table->string('source', 50)->default('WALK_IN'); // WALK_IN, CALL, WHATSAPP
            $table->dateTime('inquiry_at');
            $table->dateTime('next_follow_up_at')->nullable();
            $table->string('status', 30)->default('FOLLOW_UP'); // HOT, FOLLOW_UP, CONVERTED, CLOSED
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
