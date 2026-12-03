<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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

        $indexes = collect(Schema::getIndexes('schedule_officers'));

        $hasScheduleIndex = $indexes->contains(fn (array $idx) => $idx['columns'] === ['schedule_id']);
        $hasUserIndex = $indexes->contains(fn (array $idx) => $idx['columns'] === ['user_id']);

        if (!$hasScheduleIndex || !$hasUserIndex) {
            Schema::table('schedule_officers', function (Blueprint $table) use ($hasScheduleIndex, $hasUserIndex) {
                if (!$hasScheduleIndex) {
                    $table->index('schedule_id', 'schedule_officers_schedule_id_idx');
                }
                if (!$hasUserIndex) {
                    $table->index('user_id', 'schedule_officers_user_id_idx');
                }
            });
        }

        $compositeUniqueNames = collect(Schema::getIndexes('schedule_officers'))
            ->filter(function (array $idx) {
                $cols = array_values($idx['columns'] ?? []);
                return !empty($idx['unique']) && $cols === ['schedule_id', 'user_id'];
            })
            ->pluck('name')
            ->values();

        if ($compositeUniqueNames->isNotEmpty()) {
            Schema::table('schedule_officers', function (Blueprint $table) use ($compositeUniqueNames) {
                foreach ($compositeUniqueNames as $indexName) {
                    $table->dropUnique($indexName);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('schedule_officers')) {
            return;
        }

        $hasDuplicatePairs = DB::table('schedule_officers')
            ->select('schedule_id', 'user_id')
            ->groupBy('schedule_id', 'user_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        $hasUnique = collect(Schema::getIndexes('schedule_officers'))
            ->contains(function (array $idx) {
                $cols = array_values($idx['columns'] ?? []);
                return !empty($idx['unique']) && $cols === ['schedule_id', 'user_id'];
            });

        if (!$hasDuplicatePairs && !$hasUnique) {
            Schema::table('schedule_officers', function (Blueprint $table) {
                $table->unique(['schedule_id', 'user_id']);
            });
        }
    }
};
