<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->unsignedInteger('sample_quota')->default(0)->after('officer_status')->comment('Jumlah target sampel');
            $table->string('sample_unit', 50)->default('Rumah Tangga')->after('sample_quota')->comment('Satuan sampel (Rumah Tangga, Keluarga, Sensus, SLS, dll)');
            $table->unsignedInteger('perjadin_quota')->default(1)->after('sample_unit')->comment('Jumlah kuota perjalanan dinas');
            $table->string('perjadin_unit', 20)->default('OK')->after('perjadin_quota')->comment('Satuan perjadin: OK (Lebih dari 8 jam) atau OP (Sampai 8 jam)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn(['sample_quota', 'sample_unit', 'perjadin_quota', 'perjadin_unit']);
        });
    }
};
