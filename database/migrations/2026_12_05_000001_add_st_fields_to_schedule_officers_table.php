<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_officers', function (Blueprint $table) {
            if (!Schema::hasColumn('schedule_officers', 'st_number')) {
                $table->string('st_number', 150)->nullable()->after('destination_location');
            }
            if (!Schema::hasColumn('schedule_officers', 'st_date')) {
                $table->date('st_date')->nullable()->after('st_number');
            }
            if (!Schema::hasColumn('schedule_officers', 'st_subject')) {
                $table->text('st_subject')->nullable()->after('st_date');
            }
            if (!Schema::hasColumn('schedule_officers', 'st_document_link')) {
                $table->string('st_document_link', 500)->nullable()->after('st_subject');
            }
        });

        // Pisahkan data per-petugas yang sebelumnya tersimpan pada kolom sk_* jika nilainya bukan salinan SK jadwal induk
        $rows = DB::table('schedule_officers as so')
            ->leftJoin('schedules as s', 's.id', '=', 'so.schedule_id')
            ->select(
                'so.id',
                'so.sk_number',
                'so.sk_date',
                'so.sk_subject',
                'so.sk_document_link',
                's.sk_number as sched_sk_number',
                's.sk_date as sched_sk_date',
                's.sk_subject as sched_sk_subject',
                's.sk_document_link as sched_sk_document_link'
            )
            ->get();

        foreach ($rows as $row) {
            $hasCustomPerOfficerData = ($row->sk_number !== null && $row->sk_number !== '' && $row->sk_number !== $row->sched_sk_number)
                || ($row->sk_subject !== null && $row->sk_subject !== '' && $row->sk_subject !== $row->sched_sk_subject);

            if ($hasCustomPerOfficerData) {
                DB::table('schedule_officers')
                    ->where('id', $row->id)
                    ->update([
                        'st_number' => $row->sk_number,
                        'st_date' => $row->sk_date,
                        'st_subject' => $row->sk_subject,
                        'st_document_link' => $row->sk_document_link,
                        'sk_number' => $row->sched_sk_number,
                        'sk_date' => $row->sched_sk_date,
                        'sk_subject' => $row->sched_sk_subject,
                        'sk_document_link' => $row->sched_sk_document_link,
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('schedule_officers', function (Blueprint $table) {
            foreach (['st_document_link', 'st_subject', 'st_date', 'st_number'] as $col) {
                if (Schema::hasColumn('schedule_officers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
