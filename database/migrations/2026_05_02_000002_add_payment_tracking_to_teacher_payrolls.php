<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_payrolls', function (Blueprint $table) {
            $table->enum('payment_status', ['pending', 'paid'])->default('pending')->after('net_salary');
            $table->date('paid_date')->nullable()->after('payment_status');
            $table->string('payment_reference')->nullable()->after('paid_date');
            $table->text('payment_notes')->nullable()->after('payment_reference');
        });
    }

    public function down(): void
    {
        Schema::table('teacher_payrolls', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'paid_date', 'payment_reference', 'payment_notes']);
        });
    }
};
