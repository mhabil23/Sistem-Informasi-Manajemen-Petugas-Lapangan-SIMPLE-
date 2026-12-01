<?php

use App\Models\AssignmentOfficer;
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
        Schema::table('assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('assignments', 'activity_roles')) {
                $table->json('activity_roles')->nullable()->after('target_respondents');
            }
        });

        Schema::table('assignment_officers', function (Blueprint $table) {
            if (Schema::hasColumn('assignment_officers', 'activity_role')) {
                $table->string('activity_role', 120)->default('PPL')->change();
            }
        });

        Schema::table('assignment_officers', function (Blueprint $table) {
            if (!Schema::hasColumn('assignment_officers', 'activity_roles')) {
                $table->json('activity_roles')->nullable()->after('activity_role');
            }
        });

        // Backfill default 3 survey roles on existing assignments that have none yet
        DB::table('assignments')
            ->whereNull('activity_roles')
            ->update([
                'activity_roles' => json_encode(array_keys(AssignmentOfficer::SURVEY_ROLE_OPTIONS)),
            ]);

        // Backfill normalized multi-roles for existing assignment_officers rows
        $rows = DB::table('assignment_officers')
            ->leftJoin('users', 'assignment_officers.user_id', '=', 'users.id')
            ->select(
                'assignment_officers.id',
                'assignment_officers.specific_task',
                'assignment_officers.activity_role',
                'assignment_officers.activity_roles',
                'users.role as user_role',
                'users.position as user_position'
            )
            ->get();

        foreach ($rows as $row) {
            $existingRoles = is_string($row->activity_roles)
                ? json_decode($row->activity_roles, true)
                : $row->activity_roles;

            $roles = AssignmentOfficer::resolveRolesForRow(
                is_array($existingRoles) ? $existingRoles : null,
                $row->activity_role,
                $row->specific_task,
                $row->user_role,
                $row->user_position
            );

            DB::table('assignment_officers')
                ->where('id', $row->id)
                ->update([
                    'activity_roles' => json_encode($roles),
                    'activity_role' => implode(', ', $roles),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignment_officers', function (Blueprint $table) {
            if (Schema::hasColumn('assignment_officers', 'activity_roles')) {
                $table->dropColumn('activity_roles');
            }
        });

        Schema::table('assignments', function (Blueprint $table) {
            if (Schema::hasColumn('assignments', 'activity_roles')) {
                $table->dropColumn('activity_roles');
            }
        });
    }
};
