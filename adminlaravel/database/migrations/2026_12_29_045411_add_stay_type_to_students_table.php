<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'stay_type')) {
                $table->string('stay_type', 20)->default('MONTHLY')->after('monthly_rent');
            }
            if (!Schema::hasColumn('students', 'daily_rate')) {
                $table->decimal('daily_rate', 10, 2)->default(0)->after('stay_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['stay_type', 'daily_rate']);
        });
    }
};
