<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('schedules', 'basis_dipa')) {
                $table->text('basis_dipa')->nullable()->after('daily_allowance');
            }
            if (!Schema::hasColumn('schedules', 'sk_number')) {
                $table->string('sk_number', 150)->nullable()->after('basis_dipa');
            }
            if (!Schema::hasColumn('schedules', 'sk_date')) {
                $table->date('sk_date')->nullable()->after('sk_number');
            }
            if (!Schema::hasColumn('schedules', 'sk_subject')) {
                $table->text('sk_subject')->nullable()->after('sk_date');
            }
            if (!Schema::hasColumn('schedules', 'sk_document_link')) {
                $table->string('sk_document_link', 500)->nullable()->after('sk_subject');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            foreach (['sk_document_link', 'sk_subject', 'sk_date', 'sk_number', 'basis_dipa'] as $col) {
                if (Schema::hasColumn('schedules', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
