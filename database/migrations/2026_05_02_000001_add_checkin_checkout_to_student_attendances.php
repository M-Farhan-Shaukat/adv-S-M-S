<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_attendances', function (Blueprint $table) {
            $table->time('check_in_at')->nullable()->after('status');
            $table->time('check_out_at')->nullable()->after('check_in_at');
            $table->time('expected_check_in_at')->nullable()->after('check_out_at');
            $table->time('expected_check_out_at')->nullable()->after('expected_check_in_at');
            $table->boolean('is_late')->default(false)->after('expected_check_out_at');
            $table->boolean('is_early_departure')->default(false)->after('is_late');
            $table->foreignId('recorded_by')->nullable()
                ->constrained('users')->nullOnDelete()
                ->after('is_early_departure');
        });
    }

    public function down(): void
    {
        Schema::table('student_attendances', function (Blueprint $table) {
            $table->dropForeign(['recorded_by']);
            $table->dropColumn([
                'check_in_at', 'check_out_at',
                'expected_check_in_at', 'expected_check_out_at',
                'is_late', 'is_early_departure', 'recorded_by',
            ]);
        });
    }
};
