<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Schedule extends Model
{
    use HasFactory, SoftDeletes;

    public const UNIT_OK = 'OK';
    public const UNIT_OP = 'OP';
    public const DEFAULT_TRANSPORT_COST = 170000;
    public const DEFAULT_DAILY_ALLOWANCE = 150000;
    public const ORIGIN_KANTOR_BPS = 'Kantor BPS Kolaka Utara';
    public const ORIGIN_WILAYAH_TUGAS = 'Wilayah Tugas Masing-masing';

    public static function originLocationOptions(): array
    {
        return [
            self::ORIGIN_KANTOR_BPS,
            self::ORIGIN_WILAYAH_TUGAS,
        ];
    }

    protected $fillable = [
        'title',
        'assignment_id',
        'officer_id',
        'start_time',
        'end_time',
        'location',
        'origin_location',
        'destination_location',
        'notes',
        'status',
        'officer_status',
        'sample_quota',
        'sample_unit',
        'perjadin_quota',
        'perjadin_unit',
        'transport_cost',
        'daily_allowance',
        'basis_dipa',
        'sk_number',
        'sk_date',
        'sk_subject',
        'sk_document_link',
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'sample_quota' => 'integer',
            'perjadin_quota' => 'integer',
            'transport_cost' => 'integer',
            'daily_allowance' => 'integer',
            'sk_date' => 'date',
        ];
    }

    public static function parseRupiahAmount(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return max(0, (int) round((float) $value));
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }
        if (preg_match('/^\d+\.\d{1,2}$/', $trimmed)) {
            return max(0, (int) round((float) $trimmed));
        }

        $withoutDecimalComma = preg_replace('/,[0-9]{1,2}$/', '', $trimmed) ?? $trimmed;
        $digits = preg_replace('/[^0-9]/', '', $withoutDecimalComma);
        if ($digits === '' || $digits === null) {
            return null;
        }

        return max(0, (int) $digits);
    }

    public static function normalizePerjadinCosts(?string $unit, mixed $transportCost = null, mixed $dailyAllowance = null): array
    {
        $normalizedUnit = strtoupper(trim((string) $unit));
        $parsedTransport = self::parseRupiahAmount($transportCost);
        $parsedDaily = self::parseRupiahAmount($dailyAllowance);

        if ($normalizedUnit === self::UNIT_OK) {
            return [
                'transport_cost' => $parsedTransport ?? self::DEFAULT_TRANSPORT_COST,
                'daily_allowance' => null,
            ];
        }

        if ($normalizedUnit === self::UNIT_OP) {
            return [
                'transport_cost' => $parsedTransport ?? self::DEFAULT_TRANSPORT_COST,
                'daily_allowance' => $parsedDaily ?? self::DEFAULT_DAILY_ALLOWANCE,
            ];
        }

        return [
            'transport_cost' => null,
            'daily_allowance' => null,
        ];
    }

    public function getPerjadinUnitLabelAttribute(): string
    {
        $unit = strtoupper($this->perjadin_unit ?? 'OK');
        if ($unit === 'OP') {
            return 'OP (>8 Jam dalam kota)';
        }
        return 'OK (≤8 Jam dalam kota)';
    }

    public function isDynamicOriginLocation(): bool
    {
        return str_contains(strtolower(trim((string) $this->origin_location)), 'wilayah tugas');
    }

    /**
     * Resolve lokasi asal perjalanan petugas sesuai opsi jadwal.
     */
    public function resolveOfficerOriginLocation(int $userId, ?ScheduleOfficer $slot = null): string
    {
        $rawOrigin = trim((string) ($this->origin_location ?? ''));
        if ($rawOrigin === '') {
            return self::ORIGIN_KANTOR_BPS;
        }

        if (!$this->isDynamicOriginLocation()) {
            return $rawOrigin;
        }

        if ($this->assignment_id) {
            $assignmentOfficer = AssignmentOfficer::where('assignment_id', $this->assignment_id)
                ->where('user_id', $userId)
                ->first();

            if ($assignmentOfficer) {
                $destLoc = trim((string) $assignmentOfficer->destination_location);
                if ($destLoc !== '') {
                    return $destLoc;
                }

                $originLoc = trim((string) $assignmentOfficer->origin_location);
                if ($originLoc !== '' && strtolower($originLoc) !== 'match') {
                    return $originLoc;
                }
            }
        }

        $user = User::withTrashed()->find($userId);
        if ($user) {
            $userOrigin = trim((string) $user->resolved_origin_location);
            if ($userOrigin !== '') {
                return $userOrigin;
            }
        }

        $slot ??= $this->getOfficerQuotaRecord($userId);
        $slotDest = trim((string) ($slot?->destination_location ?? ''));
        if ($slotDest !== '' && !str_contains(strtolower($slotDest), 'wilayah tugas')) {
            return $slotDest;
        }

        return self::ORIGIN_WILAYAH_TUGAS;
    }

    public function getRouteLocationLabelAttribute(): string
    {
        if ($this->origin_location && $this->destination_location) {
            return $this->origin_location . ' → ' . $this->destination_location;
        }
        return $this->destination_location ?: ($this->origin_location ?: ($this->location ?: '-'));
    }

    public function scheduleOfficers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ScheduleOfficer::class, 'schedule_id');
    }

    public function reports(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OfficerReport::class, 'schedule_id');
    }

    /**
     * Dapatkan record alokasi slot utama petugas (atau slot berikutnya sesuai progres).
     */
    public function getOfficerQuotaRecord(int $userId, int $usedCount = 0): ?ScheduleOfficer
    {
        $rows = $this->relationLoaded('scheduleOfficers')
            ? $this->scheduleOfficers->where('user_id', $userId)
            : $this->scheduleOfficers()->where('user_id', $userId)->get();

        $activeRows = $rows->where('is_active', true)
            ->sortBy(fn (ScheduleOfficer $row) => sprintf(
                '%s_%010d',
                $row->execution_date ? $row->execution_date->format('Y-m-d') : '9999-12-31',
                $row->id
            ))
            ->values();

        if ($activeRows->isEmpty()) {
            return $rows->sortBy('id')->first();
        }

        $slotIdx = min(max(0, $usedCount), $activeRows->count() - 1);
        return $activeRows->get($slotIdx);
    }

    /**
     * Dapatkan kuota perjadin dan sisa kuota untuk petugas tertentu (termasuk slot duplikat 0/2).
     */
    public function getOfficerPerjadinInfo(int $userId): array
    {
        $rows = $this->relationLoaded('scheduleOfficers')
            ? $this->scheduleOfficers->where('user_id', $userId)
            : $this->scheduleOfficers()->where('user_id', $userId)->get();

        $usedCount = $this->relationLoaded('reports')
            ? $this->reports->where('user_id', $userId)->count()
            : OfficerReport::where('user_id', $userId)->where('schedule_id', $this->id)->count();

        if ($rows->isEmpty()) {
            $quota = (int) ($this->perjadin_quota ?? 1);
            $unit = strtoupper($this->perjadin_unit ?? 'OK');
            $costs = self::normalizePerjadinCosts($unit, $this->transport_cost, $this->daily_allowance);
            $remainingQuota = max(0, $quota - $usedCount);

            return [
                'quota' => $quota,
                'unit' => $unit,
                'used' => $usedCount,
                'remaining' => $remainingQuota,
                'is_locked' => $remainingQuota <= 0,
                'slot' => null,
                'slot_count' => 0,
                'execution_date' => null,
                'origin_location' => $this->resolveOfficerOriginLocation($userId),
                'destination_location' => $this->destination_location ?: ($this->location ?: 'Kabupaten Kolaka Utara'),
                'transport_cost' => $costs['transport_cost'],
                'daily_allowance' => $costs['daily_allowance'],
                'sk_number' => $this->sk_number,
                'sk_date' => $this->sk_date?->format('Y-m-d'),
                'sk_subject' => $this->sk_subject,
                'sk_document_link' => $this->sk_document_link,
            ];
        }

        $activeRows = $rows->where('is_active', true)
            ->sortBy(fn (ScheduleOfficer $row) => sprintf(
                '%s_%010d',
                $row->execution_date ? $row->execution_date->format('Y-m-d') : '9999-12-31',
                $row->id
            ))
            ->values();

        if ($activeRows->isEmpty()) {
            return [
                'quota' => 0,
                'unit' => strtoupper($rows->first()?->perjadin_unit ?? ($this->perjadin_unit ?? 'OK')),
                'used' => $usedCount,
                'remaining' => 0,
                'is_locked' => true,
                'slot' => null,
                'slot_count' => 0,
                'execution_date' => null,
                'origin_location' => $this->resolveOfficerOriginLocation($userId),
                'destination_location' => $this->destination_location ?: ($this->location ?: 'Kabupaten Kolaka Utara'),
                'transport_cost' => $this->transport_cost,
                'daily_allowance' => $this->daily_allowance,
                'sk_number' => null,
                'sk_date' => null,
                'sk_subject' => null,
                'sk_document_link' => null,
            ];
        }

        $quota = (int) $activeRows->sum(fn (ScheduleOfficer $slot) => max(0, (int) ($slot->perjadin_quota ?? 0)));
        $slotIdx = min($usedCount, $activeRows->count() - 1);
        /** @var ScheduleOfficer|null $currentSlot */
        $currentSlot = $activeRows->get($slotIdx);

        $unit = strtoupper($currentSlot?->perjadin_unit ?? ($this->perjadin_unit ?? 'OK'));
        $remainingQuota = max(0, $quota - $usedCount);

        return [
            'quota' => $quota,
            'unit' => $unit,
            'used' => $usedCount,
            'remaining' => $remainingQuota,
            'is_locked' => $remainingQuota <= 0,
            'slot' => $currentSlot,
            'slot_count' => $activeRows->count(),
            'execution_date' => $currentSlot?->execution_date?->format('Y-m-d'),
            'origin_location' => $this->resolveOfficerOriginLocation($userId, $currentSlot),
            'destination_location' => $currentSlot?->resolvedDestinationLocation() ?? ($this->destination_location ?: ($this->location ?: 'Kabupaten Kolaka Utara')),
            'transport_cost' => $currentSlot?->resolvedTransportCost() ?? $this->transport_cost,
            'daily_allowance' => $currentSlot?->resolvedDailyAllowance() ?? $this->daily_allowance,
            'sk_number' => $currentSlot?->sk_number ?: $this->sk_number,
            'sk_date' => ($currentSlot?->sk_date ?? $this->sk_date)?->format('Y-m-d'),
            'sk_subject' => $currentSlot?->sk_subject ?: $this->sk_subject,
            'sk_document_link' => $currentSlot?->sk_document_link ?: $this->sk_document_link,
        ];
    }

    public function officers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'schedule_officers', 'schedule_id', 'user_id')
                    ->withPivot([
                        'id',
                        'member_type',
                        'activity_role',
                        'execution_date',
                        'sample_quota',
                        'sample_unit',
                        'perjadin_quota',
                        'perjadin_unit',
                        'destination_location',
                        'transport_cost',
                        'daily_allowance',
                        'sk_number',
                        'sk_date',
                        'sk_subject',
                        'sk_document_link',
                        'is_active',
                        'notes',
                    ])
                    ->withTimestamps();
    }

    public function getSampleFormattedAttribute(): string
    {
        return ($this->sample_quota ?? 0) . ' ' . ($this->sample_unit ?? 'Rumah Tangga');
    }

    public function isOfficerActive(): bool
    {
        return ($this->officer_status ?? 'active') === 'active';
    }

    public function getOfficerStatusLabelAttribute(): string
    {
        return ($this->officer_status ?? 'active') === 'active' ? 'Aktif' : 'Tidak Aktif';
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_id');
    }
}

