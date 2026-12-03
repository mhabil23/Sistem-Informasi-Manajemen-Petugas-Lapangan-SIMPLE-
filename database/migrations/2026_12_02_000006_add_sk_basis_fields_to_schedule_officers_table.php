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
            if (!Schema::hasColumn('schedule_officers', 'sk_number')) {
                $table->string('sk_number', 150)->nullable()->after('destination_location');
            }
            if (!Schema::hasColumn('schedule_officers', 'sk_date')) {
                $table->date('sk_date')->nullable()->after('sk_number');
            }
            if (!Schema::hasColumn('schedule_officers', 'sk_subject')) {
                $table->text('sk_subject')->nullable()->after('sk_date');
            }
            if (!Schema::hasColumn('schedule_officers', 'sk_document_link')) {
                $table->string('sk_document_link', 500)->nullable()->after('sk_subject');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('schedule_officers')) {
            return;
        }

        $cols = array_values(array_filter(
            ['sk_number', 'sk_date', 'sk_subject', 'sk_document_link'],
            fn (string $col) => Schema::hasColumn('schedule_officers', $col)
        ));

        if (!empty($cols)) {
            Schema::table('schedule_officers', function (Blueprint $table) use ($cols) {
                $table->dropColumn($cols);
            });
        }
    }
};
