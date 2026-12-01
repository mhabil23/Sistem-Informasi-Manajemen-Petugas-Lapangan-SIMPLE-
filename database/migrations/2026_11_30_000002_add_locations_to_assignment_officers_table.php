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
        Schema::table('assignment_officers', function (Blueprint $table) {
            if (!Schema::hasColumn('assignment_officers', 'origin_location')) {
                $table->string('origin_location', 255)->nullable()->after('specific_task');
            }
            if (!Schema::hasColumn('assignment_officers', 'destination_location')) {
                $table->string('destination_location', 255)->nullable()->after('origin_location');
            }
        });

        // Backfill existing rows with intelligent defaults from User domicile & Assignment/Respondent locations
        $officers = DB::table('assignment_officers')
            ->leftJoin('users', 'assignment_officers.user_id', '=', 'users.id')
            ->leftJoin('assignments', 'assignment_officers.assignment_id', '=', 'assignments.id')
            ->select(
                'assignment_officers.id',
                'assignment_officers.assignment_id',
                'assignment_officers.user_id',
                'assignment_officers.member_type',
                'users.district as user_district',
                'users.village as user_village',
                'users.address as user_address',
                'users.role as user_role',
                'assignments.location as assignment_location'
            )
            ->get();

        foreach ($officers as $row) {
            // 1. Resolve Origin Location
            $origin = $row->user_district;
            if ($origin && $row->user_village) {
                $origin .= ' (' . $row->user_village . ')';
            } elseif (!$origin) {
                $origin = (strtolower($row->member_type ?? '') === 'organik' || $row->user_role === 'pegawai')
                    ? 'BPS Kolaka Utara'
                    : ($row->user_address ?: 'Kolaka Utara');
            }

            // 2. Resolve Destination Location (Wilayah Tugas)
            $destination = null;
            if ($row->assignment_id && $row->user_id) {
                $respondentDistricts = DB::table('respondents')
                    ->where('assignment_id', $row->assignment_id)
                    ->where('officer_id', $row->user_id)
                    ->whereNotNull('district')
                    ->where('district', '!=', '')
                    ->distinct()
                    ->pluck('district')
                    ->all();

                if (!empty($respondentDistricts)) {
                    $destination = implode(', ', $respondentDistricts);
                }
            }

            if (!$destination) {
                $destination = $row->assignment_location ?: ($row->user_district ?: 'Kabupaten Kolaka Utara');
            }

            DB::table('assignment_officers')
                ->where('id', $row->id)
                ->update([
                    'origin_location' => $origin,
                    'destination_location' => $destination,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignment_officers', function (Blueprint $table) {
            if (Schema::hasColumn('assignment_officers', 'destination_location')) {
                $table->dropColumn('destination_location');
            }
            if (Schema::hasColumn('assignment_officers', 'origin_location')) {
                $table->dropColumn('origin_location');
            }
        });
    }
};
