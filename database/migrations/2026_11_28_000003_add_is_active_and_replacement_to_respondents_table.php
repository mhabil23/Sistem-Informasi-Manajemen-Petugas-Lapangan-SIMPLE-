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
        Schema::table('respondents', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('progress_status');
            $table->string('inactive_reason')->nullable()->after('is_active');
            $table->text('inactive_notes')->nullable()->after('inactive_reason');
            $table->foreignId('replacement_for_id')->nullable()->constrained('respondents')->nullOnDelete()->after('inactive_notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('respondents', function (Blueprint $table) {
            $table->dropForeign(['replacement_for_id']);
            $table->dropColumn(['is_active', 'inactive_reason', 'inactive_notes', 'replacement_for_id']);
        });
    }
};
