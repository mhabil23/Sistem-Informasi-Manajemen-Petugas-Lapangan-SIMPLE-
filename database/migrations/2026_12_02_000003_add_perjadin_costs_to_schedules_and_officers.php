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
        if (Schema::hasTable('schedules')) {
            Schema::table('schedules', function (Blueprint $table) {
                if (!Schema::hasColumn('schedules', 'transport_cost')) {
                    $table->unsignedInteger('transport_cost')->nullable()->after('perjadin_unit');
                }
                if (!Schema::hasColumn('schedules', 'daily_allowance')) {
                    $table->unsignedInteger('daily_allowance')->nullable()->after('transport_cost');
                }
            });
        }

        if (Schema::hasTable('schedule_officers')) {
            Schema::table('schedule_officers', function (Blueprint $table) {
                if (!Schema::hasColumn('schedule_officers', 'transport_cost')) {
                    $table->unsignedInteger('transport_cost')->nullable()->after('perjadin_unit');
                }
                if (!Schema::hasColumn('schedule_officers', 'daily_allowance')) {
                    $table->unsignedInteger('daily_allowance')->nullable()->after('transport_cost');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('schedules')) {
            Schema::table('schedules', function (Blueprint $table) {
                $cols = array_values(array_filter(['transport_cost', 'daily_allowance'], fn ($c) => Schema::hasColumn('schedules', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('schedule_officers')) {
            Schema::table('schedule_officers', function (Blueprint $table) {
                $cols = array_values(array_filter(['transport_cost', 'daily_allowance'], fn ($c) => Schema::hasColumn('schedule_officers', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
