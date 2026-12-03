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
            if (!Schema::hasColumn('schedule_officers', 'execution_date')) {
                $table->date('execution_date')->nullable()->after('activity_role');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('schedule_officers') || !Schema::hasColumn('schedule_officers', 'execution_date')) {
            return;
        }

        Schema::table('schedule_officers', function (Blueprint $table) {
            $table->dropColumn('execution_date');
        });
    }
};
