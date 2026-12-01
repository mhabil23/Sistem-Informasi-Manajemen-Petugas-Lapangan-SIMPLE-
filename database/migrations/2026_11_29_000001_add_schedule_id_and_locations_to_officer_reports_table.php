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
        Schema::table('officer_reports', function (Blueprint $table) {
            $table->foreignId('schedule_id')->nullable()->after('assignment_id')->constrained('schedules')->nullOnDelete();
            $table->string('origin_location')->nullable()->after('activity_location');
            $table->string('destination_location')->nullable()->after('origin_location');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('officer_reports', function (Blueprint $table) {
            $table->dropForeign(['schedule_id']);
            $table->dropColumn(['schedule_id', 'origin_location', 'destination_location']);
        });
    }
};
