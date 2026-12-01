<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentOfficer extends Model
{
    use HasFactory;

    public const TYPE_MITRA = 'Mitra';
    public const TYPE_ORGANIK = 'Organik';

    public const MEMBER_TYPES = [
        self::TYPE_MITRA,
        self::TYPE_ORGANIK,
    ];

    public const ROLE_PPL = 'PPL';
    public const ROLE_PML = 'PML';
    public const ROLE_PENGAWAS_KABUPATEN = 'Pengawas Kabupaten';
    public const ROLE_PCL = 'PCL';
    public const ROLE_PSMS = 'PSMS';

    /**
     * Primary 3 survey roles discussed for SPKRT and related field surveys.
     */
    public const SURVEY_ROLE_OPTIONS = [
        self::ROLE_PPL => 'PPL (Petugas Pendataan)',
        self::ROLE_PML => 'PML (Pengawas / Pemeriksa)',
        self::ROLE_PENGAWAS_KABUPATEN => 'Pengawas Kabupaten',
    ];

    /**
     * All supported canonical role keys (including legacy PCL/PSMS compatibility).
     */
    public const ALL_ROLE_OPTIONS = [
        self::ROLE_PPL => 'PPL (Petugas Pendataan)',
        self::ROLE_PML => 'PML (Pengawas / Pemeriksa)',
        self::ROLE_PENGAWAS_KABUPATEN => 'Pengawas Kabupaten',
        self::ROLE_PCL => 'PCL (Pencacah Lapangan)',
        self::ROLE_PSMS => 'PSMS / Koseka',
    ];

    protected $table = 'assignment_officers';

    protected $fillable = [
        'assignment_id',
        'user_id',
        'member_type',
        'origin_location',
        'destination_location',
        'specific_task',
        'activity_role',
        'activity_roles',
        'is_active',
        'status',
        'progress_notes',
    ];

    protected function casts(): array
    {
        return [
            'activity_roles' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected $attributes = [
        'member_type' => self::TYPE_MITRA,
        'is_active' => true,
    ];

    public function scopeActive($query)
    {
        return $query->where('assignment_officers.is_active', true);
    }

    protected static function booted(): void
    {
        static::saving(function (AssignmentOfficer $member) {
            $member->member_type = static::canonicalizeMemberType($member->member_type) ?? self::TYPE_MITRA;

            if (!empty($member->activity_roles) && is_array($member->activity_roles)) {
                $roles = static::normalizeRoles($member->activity_roles);
                if (!empty($roles)) {
                    $member->activity_roles = $roles;
                    $member->activity_role = implode(', ', $roles);
                    return;
                }
            }

            if (!empty($member->activity_role)) {
                $roles = static::normalizeRoles(explode(',', (string) $member->activity_role));
                if (!empty($roles)) {
                    $member->activity_roles = $roles;
                    $member->activity_role = implode(', ', $roles);
                }
            }
        });
    }

    /**
     * Get the normalized ordered list of roles for this assignment member.
     *
     * @return array<int, string>
     */
    public function getRolesListAttribute(): array
    {
        $raw = $this->activity_roles;
        if (!empty($raw) && is_array($raw)) {
            return static::normalizeRoles($raw);
        }

        if (!empty($this->activity_role)) {
            return static::normalizeRoles(explode(',', (string) $this->activity_role));
        }

        return [self::ROLE_PPL];
    }

    /**
     * Comma-joined short role display label.
     */
    public function getRolesSummaryAttribute(): string
    {
        return implode(', ', array_map(
            fn(string $role) => static::roleBadgeMeta($role)['short_label'],
            $this->roles_list
        ));
    }

    public function hasRole(string $role): bool
    {
        $canonical = static::canonicalizeRole($role);
        return $canonical !== null && in_array($canonical, $this->roles_list, true);
    }

    public function getResolvedMemberTypeAttribute(): string
    {
        return static::canonicalizeMemberType($this->member_type) ?? static::resolveMemberType(
            null,
            $this->specific_task,
            $this->roles_list,
            $this->user?->role,
            $this->user?->position,
            $this->user?->nik
        );
    }

    public static function canonicalizeMemberType(?string $raw): ?string
    {
        $clean = strtolower(trim((string) $raw));
        if ($clean === '') {
            return null;
        }
        if (str_contains($clean, 'organik') || $clean === 'pegawai') {
            return self::TYPE_ORGANIK;
        }
        if (str_contains($clean, 'mitra') || $clean === 'petugas') {
            return self::TYPE_MITRA;
        }

        return null;
    }

    /**
     * Resolve whether an officer on an assignment is Mitra or Organik.
     */
    public static function resolveMemberType(
        ?string $explicitType = null,
        ?string $specificTask = null,
        array $roles = [],
        ?string $userRole = null,
        ?string $userPosition = null,
        ?string $userNik = null
    ): string {
        $canonical = static::canonicalizeMemberType($explicitType);
        if ($canonical !== null) {
            return $canonical;
        }

        $taskLower = strtolower(trim((string) $specificTask));
        $posLower = strtolower(trim((string) $userPosition));

        if ($taskLower !== '') {
            if (str_contains($taskLower, 'mitra')) {
                return self::TYPE_MITRA;
            }
            if (
                str_contains($taskLower, 'organik') ||
                str_contains($taskLower, 'statistisi') ||
                str_contains($taskLower, 'bps kabupaten') ||
                str_contains($taskLower, 'pranata') ||
                str_contains($taskLower, 'subbagian') ||
                str_contains($taskLower, 'kepala bps') ||
                str_contains($taskLower, 'pengawas kab')
            ) {
                return self::TYPE_ORGANIK;
            }
        }

        if ($posLower !== '') {
            if (str_contains($posLower, 'mitra')) {
                return self::TYPE_MITRA;
            }
            if (
                str_contains($posLower, 'statistisi') ||
                str_contains($posLower, 'kepala') ||
                str_contains($posLower, 'analis') ||
                str_contains($posLower, 'pranata') ||
                str_contains($posLower, 'operator layanan') ||
                str_contains($posLower, 'pegawai bps')
            ) {
                return self::TYPE_ORGANIK;
            }
        }

        if ($userRole === 'pegawai' && !empty($userNik)) {
            return self::TYPE_ORGANIK;
        }

        if (in_array(self::ROLE_PENGAWAS_KABUPATEN, $roles, true)) {
            return self::TYPE_ORGANIK;
        }

        if ($userRole === 'pegawai') {
            return self::TYPE_ORGANIK;
        }

        return self::TYPE_MITRA;
    }

    /**
     * Presentation metadata for the 2 officer membership roles (Mitra vs Organik).
     *
     * @return array{key: string, label: string, badge_class: string, badge_style: string, icon: string}
     */
    public static function memberTypeBadgeMeta(string $type): array
    {
        $canonical = static::canonicalizeMemberType($type) ?? self::TYPE_MITRA;

        return match ($canonical) {
            self::TYPE_ORGANIK => [
                'key' => self::TYPE_ORGANIK,
                'label' => 'Organik',
                'badge_class' => 'border',
                'badge_style' => 'background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE !important;',
                'icon' => 'bi-building-check',
            ],
            default => [
                'key' => self::TYPE_MITRA,
                'label' => 'Mitra',
                'badge_class' => 'border',
                'badge_style' => 'background: #FFF7ED; color: #C2410C; border-color: #FED7AA !important;',
                'icon' => 'bi-person-badge',
            ],
        };
    }

    /**
     * Canonicalize a raw role string into a standard survey role key.
     */
    public static function canonicalizeRole(?string $rawRole): ?string
    {
        $clean = trim((string) $rawRole);
        if ($clean === '') {
            return null;
        }

        $lower = strtolower($clean);

        if (str_contains($lower, 'pengawas kab') || $lower === 'pengawas_kabupaten' || $lower === 'pengawas kabupaten') {
            return self::ROLE_PENGAWAS_KABUPATEN;
        }
        if ($lower === 'ppl' || str_contains($lower, 'pendata')) {
            return self::ROLE_PPL;
        }
        if ($lower === 'pml' || str_contains($lower, 'pemeriksa')) {
            return self::ROLE_PML;
        }
        if ($lower === 'psms' || str_contains($lower, 'koseka')) {
            return self::ROLE_PSMS;
        }
        if ($lower === 'pcl' || str_contains($lower, 'pencacah')) {
            return self::ROLE_PCL;
        }

        if ($lower === 'pengawas') {
            return self::ROLE_PML;
        }

        return $clean;
    }

    /**
     * Normalize, canonicalize, and deduplicate an array of role values in canonical order.
     *
     * @return array<int, string>
     */
    public static function normalizeRoles(array $roles): array
    {
        $order = array_flip(array_keys(self::ALL_ROLE_OPTIONS));
        $normalized = [];

        foreach ($roles as $item) {
            if (!is_string($item)) {
                continue;
            }
            $canonical = static::canonicalizeRole($item);
            if ($canonical !== null && !in_array($canonical, $normalized, true)) {
                $normalized[] = $canonical;
            }
        }

        usort($normalized, fn(string $a, string $b) => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

        return array_values($normalized);
    }

    /**
     * Resolve roles from explicit input, fallback role string, task keywords, or user metadata.
     *
     * @return array<int, string>
     */
    public static function resolveRolesForRow(
        ?array $explicitRoles = null,
        ?string $fallbackRole = null,
        ?string $specificTask = null,
        ?string $userRole = null,
        ?string $userPosition = null
    ): array {
        if (!empty($explicitRoles)) {
            $normalized = static::normalizeRoles($explicitRoles);
            if (!empty($normalized)) {
                return $normalized;
            }
        }

        $detected = static::detectRolesFromText((string) $specificTask, $userRole, $userPosition);
        if (!empty($detected)) {
            return $detected;
        }

        if (!empty($fallbackRole)) {
            $fromFallback = static::normalizeRoles(explode(',', $fallbackRole));
            if (!empty($fromFallback)) {
                return $fromFallback;
            }
        }

        return [$userRole === 'pegawai' ? self::ROLE_PML : self::ROLE_PPL];
    }

    /**
     * Detect canonical role keys from task descriptions or user position strings.
     *
     * @return array<int, string>
     */
    public static function detectRolesFromText(string $specificTask, ?string $userRole = null, ?string $userPosition = null): array
    {
        $taskLower = strtolower(trim($specificTask));
        $posLower = strtolower(trim((string) $userPosition));
        $detected = [];

        if ($taskLower !== '') {
            if (str_contains($taskLower, 'ppl') || str_contains($taskLower, 'pendataan')) {
                $detected[] = self::ROLE_PPL;
            }
            if (str_contains($taskLower, 'pml') || str_contains($taskLower, 'pemeriksa') || (str_contains($taskLower, 'pengawas') && !str_contains($taskLower, 'pengawas kab'))) {
                $detected[] = self::ROLE_PML;
            }
            if (
                str_contains($taskLower, 'pengawas kab') ||
                str_contains($taskLower, 'statistisi') ||
                str_contains($taskLower, 'bps kabupaten') ||
                str_contains($taskLower, 'organik') ||
                str_contains($taskLower, 'subbagian') ||
                str_contains($taskLower, 'kepala bps')
            ) {
                $detected[] = self::ROLE_PENGAWAS_KABUPATEN;
            }
            if (str_contains($taskLower, 'psms') || str_contains($taskLower, 'koseka')) {
                $detected[] = self::ROLE_PSMS;
            }
            if (str_contains($taskLower, 'pcl') || str_contains($taskLower, 'pencacah')) {
                $detected[] = self::ROLE_PCL;
            }
        }

        if (empty($detected) && $posLower !== '' && ($userRole === 'pegawai' || str_contains($posLower, 'bps') || str_contains($posLower, 'statistisi'))) {
            $detected[] = self::ROLE_PENGAWAS_KABUPATEN;
        }

        return static::normalizeRoles($detected);
    }

    /**
     * Presentation metadata (labels, icons, CSS classes) per role key.
     *
     * @return array{key: string, short_label: string, full_label: string, badge_class: string, badge_style: string, icon: string}
     */
    public static function roleBadgeMeta(string $role): array
    {
        $canonical = static::canonicalizeRole($role) ?? $role;

        return match ($canonical) {
            self::ROLE_PPL => [
                'key' => self::ROLE_PPL,
                'short_label' => 'PPL',
                'full_label' => 'PPL (Petugas Pendataan Lapangan)',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'badge_style' => '',
                'icon' => 'bi-person-badge',
            ],
            self::ROLE_PML => [
                'key' => self::ROLE_PML,
                'short_label' => 'PML',
                'full_label' => 'PML (Petugas Pemeriksa Lapangan)',
                'badge_class' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                'badge_style' => '',
                'icon' => 'bi-clipboard-check',
            ],
            self::ROLE_PENGAWAS_KABUPATEN => [
                'key' => self::ROLE_PENGAWAS_KABUPATEN,
                'short_label' => 'Pengawas Kab.',
                'full_label' => 'Pengawas Kabupaten (Pegawai Organik)',
                'badge_class' => 'border',
                'badge_style' => 'background: #F5F3FF; color: #6D28D9; border-color: #DDD6FE !important;',
                'icon' => 'bi-shield-check',
            ],
            self::ROLE_PSMS => [
                'key' => self::ROLE_PSMS,
                'short_label' => 'PSMS',
                'full_label' => 'PSMS / Koseka',
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'badge_style' => '',
                'icon' => 'bi-diagram-3',
            ],
            default => [
                'key' => $canonical,
                'short_label' => $canonical,
                'full_label' => $canonical === self::ROLE_PCL ? 'PCL (Petugas Pencacah Lapangan)' : $canonical,
                'badge_class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                'badge_style' => '',
                'icon' => 'bi-person-workspace',
            ],
        };
    }

    public function isOrganik(): bool
    {
        return strcasecmp((string) ($this->resolved_member_type ?? $this->member_type), self::TYPE_ORGANIK) === 0;
    }

    public function getResolvedOriginLocationAttribute(): string
    {
        if (!empty($this->origin_location)) {
            return $this->origin_location;
        }

        if ($this->user && !empty($this->user->district)) {
            return $this->user->district . ($this->user->village ? ' (' . $this->user->village . ')' : '');
        }

        if ($this->isOrganik()) {
            return 'BPS Kolaka Utara';
        }

        return $this->user?->address ?: 'Kolaka Utara';
    }

    public function getResolvedDestinationLocationAttribute(): string
    {
        if (!empty($this->destination_location)) {
            return $this->destination_location;
        }

        if ($this->assignment_id && $this->user_id) {
            $districts = Respondent::where('assignment_id', $this->assignment_id)
                ->where('officer_id', $this->user_id)
                ->whereNotNull('district')
                ->where('district', '!=', '')
                ->distinct()
                ->pluck('district')
                ->all();

            if (!empty($districts)) {
                return implode(', ', $districts);
            }
        }

        if ($this->hasRole(self::ROLE_PENGAWAS_KABUPATEN) || $this->hasRole(self::ROLE_PML)) {
            return $this->assignment?->location ?: 'Kabupaten Kolaka Utara';
        }

        return $this->assignment?->location ?: ($this->user?->district ?: 'Kabupaten Kolaka Utara');
    }

    public function getDisplayLocationAttribute(): string
    {
        $origin = $this->resolved_origin_location;
        $destination = $this->resolved_destination_location;

        if ($origin && $destination && strcasecmp($origin, $destination) !== 0) {
            return $origin . ' → ' . $destination;
        }

        return $destination ?: ($origin ?: '-');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}

