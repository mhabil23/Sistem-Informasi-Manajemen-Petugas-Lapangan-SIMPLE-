<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('officer_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('officer_reports', 'is_nominatif')) {
                $table->boolean('is_nominatif')->default(false)->after('status');
            }
            if (!Schema::hasColumn('officer_reports', 'nominatif_at')) {
                $table->timestamp('nominatif_at')->nullable()->after('is_nominatif');
            }
        });
    }

    public function down(): void
    {
        Schema::table('officer_reports', function (Blueprint $table) {
            foreach (['nominatif_at', 'is_nominatif'] as $col) {
                if (Schema::hasColumn('officer_reports', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
