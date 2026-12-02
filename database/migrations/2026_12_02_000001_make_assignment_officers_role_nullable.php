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
        Schema::table('assignment_officers', function (Blueprint $table) {
            if (Schema::hasColumn('assignment_officers', 'activity_role')) {
                $table->string('activity_role', 120)->nullable()->default(null)->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignment_officers', function (Blueprint $table) {
            if (Schema::hasColumn('assignment_officers', 'activity_role')) {
                $table->string('activity_role', 120)->default('PPL')->change();
            }
        });
    }
};
