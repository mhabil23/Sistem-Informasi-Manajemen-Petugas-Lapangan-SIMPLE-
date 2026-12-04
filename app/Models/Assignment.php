<?php

namespace App\Models;

use App\Services\AssignmentVisibilityService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Assignment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'start_date',
        'end_date',
        'location',
        'basis_dipa',
        'st_number',
        'st_date',
        'basis_st',
        'target_respondents',
        'activity_roles',
        'status',
        'is_enabled_by_admin',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'st_date' => 'date',
            'target_respondents' => 'integer',
            'activity_roles' => 'array',
            'is_enabled_by_admin' => 'boolean',
        ];
    }

    /**
     * Configured survey roles (2 or 3 roles) available for this activity.
     *
     * @return array<int, string>
     */
    public function getConfiguredRolesAttribute(): array
    {
        $configured = $this->activity_roles;
        if (!empty($configured) && is_array($configured)) {
            $normalized = AssignmentOfficer::normalizeRoles($configured);
            if (!empty($normalized)) {
                return $normalized;
            }
        }

        return array_keys(AssignmentOfficer::SURVEY_ROLE_OPTIONS);
    }

    public static function visibilityService(): AssignmentVisibilityService
    {
        return app(AssignmentVisibilityService::class);
    }

    public static function isGlobalPortalEnabled(): bool
    {
        return static::visibilityService()->isGlobalEnabled();
    }

    public static function setGlobalPortalEnabled(bool $enabled): void
    {
        static::visibilityService()->setGlobalEnabled($enabled);
    }

    public function isPeriodActive(?Carbon $date = null): bool
    {
        return static::visibilityService()->isPeriodActive($this, $date);
    }

    public function shouldBeShownToOfficer(?Carbon $date = null): bool
    {
        return static::visibilityService()->shouldShowToOfficer($this, $date);
    }

    public function scopeVisibleToOfficer(Builder $query, ?Carbon $date = null): Builder
    {
        return static::visibilityService()->applyVisibilityScope($query, $date);
    }

    public function visibilityStatus(?Carbon $date = null): string
    {
        return static::visibilityService()->getVisibilityStatus($this, $date);
    }

    public function getVisibilityStatusLabelAttribute(): string
    {
        return static::visibilityService()->getVisibilityStatusLabel($this);
    }

    public function getVisibilityStatusBadgeClassAttribute(): string
    {
        return static::visibilityService()->getVisibilityStatusBadgeClass($this);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function officers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'assignment_officers', 'assignment_id', 'user_id')
                    ->withTrashed()
                    ->withPivot(['id', 'member_type', 'specific_task', 'activity_role', 'activity_roles', 'is_active', 'status', 'progress_notes'])
                    ->withTimestamps();
    }

    public function assignmentOfficers(): HasMany
    {
        return $this->hasMany(AssignmentOfficer::class, 'assignment_id');
    }

    public function respondents(): HasMany
    {
        return $this->hasMany(Respondent::class, 'assignment_id');
    }

    public function respondentBasts(): HasMany
    {
        return $this->hasMany(RespondentBast::class, 'assignment_id');
    }

    public function officerBasts(): HasMany
    {
        return $this->hasMany(OfficerBast::class, 'assignment_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(OfficerReport::class, 'assignment_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'assignment_id');
    }

    /**
     * Get a map of assignment_id => array of active involved officers ['id', 'name'].
     * Combines officers from assignment_officers and respondents table.
     */
    public static function getInvolvedOfficersMap(): array
    {
        $assignments = static::orderBy('title')->get();

        $pivotOfficers = DB::table('assignment_officers')
            ->join('users', 'assignment_officers.user_id', '=', 'users.id')
            ->whereNull('users.deleted_at')
            ->where('users.status', 'active')
            ->where('assignment_officers.is_active', true)
            ->select(
                'assignment_officers.assignment_id',
                'users.id',
                'users.name',
                'assignment_officers.activity_role',
                'assignment_officers.activity_roles'
            )
            ->get();

        $respOfficers = DB::table('respondents')
            ->join('users', 'respondents.officer_id', '=', 'users.id')
            ->whereNull('users.deleted_at')
            ->where('users.status', 'active')
            ->whereNotNull('respondents.assignment_id')
            ->select(
                'respondents.assignment_id',
                'users.id',
                'users.name',
                DB::raw("'PPL' as activity_role"),
                DB::raw("NULL as activity_roles")
            )
            ->distinct()
            ->get();

        $map = [];
        foreach ($assignments as $a) {
            $map[$a->id] = [];
        }

        foreach ($pivotOfficers->concat($respOfficers)->unique(fn($item) => $item->assignment_id . '_' . $item->id)->sortBy('name') as $row) {
            if (isset($map[$row->assignment_id])) {
                $decodedRoles = is_string($row->activity_roles)
                    ? json_decode($row->activity_roles, true)
                    : $row->activity_roles;
                $hasExplicitRole = (is_array($decodedRoles) && !empty($decodedRoles))
                    || trim((string) ($row->activity_role ?? '')) !== '';
                if ($hasExplicitRole) {
                    $rolesList = AssignmentOfficer::resolveRolesForRow(
                        is_array($decodedRoles) ? $decodedRoles : null,
                        $row->activity_role ?? null
                    );
                    $shortLabels = array_map(
                        fn(string $r) => AssignmentOfficer::roleBadgeMeta($r)['short_label'],
                        $rolesList
                    );
                    $roleLabel = ' (' . implode(', ', $shortLabels) . ')';
                } else {
                    $rolesList = [];
                    $roleLabel = ' (Belum Ada Role)';
                }
                $map[$row->assignment_id][] = [
                    'id' => (int) $row->id,
                    'name' => $row->name . $roleLabel,
                    'activity_role' => implode(', ', $rolesList),
                    'activity_roles' => $rolesList,
                    'has_role' => $hasExplicitRole,
                ];
            }
        }

        return $map;
    }
}

