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
        if (!Schema::hasTable('schedule_officers')) {
            return;
        }

        Schema::table('schedule_officers', function (Blueprint $table) {
            if (!Schema::hasColumn('schedule_officers', 'destination_location')) {
                $table->string('destination_location', 255)->nullable()->after('perjadin_unit');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('schedule_officers') || !Schema::hasColumn('schedule_officers', 'destination_location')) {
            return;
        }

        Schema::table('schedule_officers', function (Blueprint $table) {
            $table->dropColumn('destination_location');
        });
    }
};
