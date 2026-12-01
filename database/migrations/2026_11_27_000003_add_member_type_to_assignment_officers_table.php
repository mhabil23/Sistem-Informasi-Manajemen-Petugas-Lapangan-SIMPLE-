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
        Schema::table('assignment_officers', function (Blueprint $table) {
            if (!Schema::hasColumn('assignment_officers', 'member_type')) {
                $table->string('member_type', 20)->default(AssignmentOfficer::TYPE_MITRA)->after('user_id')->index();
            }
        });

        $rows = DB::table('assignment_officers')
            ->leftJoin('users', 'assignment_officers.user_id', '=', 'users.id')
            ->select(
                'assignment_officers.id',
                'assignment_officers.specific_task',
                'assignment_officers.activity_role',
                'assignment_officers.activity_roles',
                'users.role as user_role',
                'users.position as user_position',
                'users.nik as user_nik'
            )
            ->get();

        foreach ($rows as $row) {
            $decodedRoles = is_string($row->activity_roles)
                ? json_decode($row->activity_roles, true)
                : $row->activity_roles;

            $roles = AssignmentOfficer::resolveRolesForRow(
                is_array($decodedRoles) ? $decodedRoles : null,
                $row->activity_role,
                $row->specific_task,
                $row->user_role,
                $row->user_position
            );

            $memberType = AssignmentOfficer::resolveMemberType(
                null,
                $row->specific_task,
                $roles,
                $row->user_role,
                $row->user_position,
                $row->user_nik
            );

            DB::table('assignment_officers')
                ->where('id', $row->id)
                ->update([
                    'member_type' => $memberType,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignment_officers', function (Blueprint $table) {
            if (Schema::hasColumn('assignment_officers', 'member_type')) {
                $table->dropColumn('member_type');
            }
        });
    }
};
