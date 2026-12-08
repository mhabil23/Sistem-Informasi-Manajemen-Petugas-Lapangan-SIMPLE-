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
    public const ORIGIN_WILAYAH_TUGAS = 'Wilayah Asal Masing-masing';

    public static function originLocationOptions(): array
    {
        return [
            self::ORIGIN_KANTOR_BPS,
            self::ORIGIN_WILAYAH_TUGAS,
        ];
    }

    public const SAMPLE_UNIT_EXCEL_CODES = [
        1 => 'Rumah Tangga',
        2 => 'Usaha',
        3 => 'Keluarga',
        4 => 'Sensus',
        5 => 'Blok Sensus',
        6 => 'SLS',
        7 => 'Responden',
    ];

    public const PERJADIN_UNIT_EXCEL_CODES = [
        1 => self::UNIT_OK,
        2 => self::UNIT_OP,
    ];

    /**
     * Convert sample_unit text into its numeric Excel code (1-7).
     */
    public static function sampleUnitToExcelCode(?string $unit): int
    {
        $clean = strtolower(trim((string) $unit));
        if ($clean === '') {
            return 1;
        }

        if (is_numeric($clean)) {
            $num = (int) $clean;
            if (isset(self::SAMPLE_UNIT_EXCEL_CODES[$num])) {
                return $num;
            }
        }

        foreach (self::SAMPLE_UNIT_EXCEL_CODES as $code => $label) {
            if (strtolower($label) === $clean) {
                return $code;
            }
        }

        return 1;
    }

    /**
     * Parse sample_unit from Excel (supports numeric codes 1-7 and text labels).
     */
    public static function parseSampleUnitFromExcel(?string $raw, string $default = 'Rumah Tangga'): string
    {
        $trimmed = trim((string) $raw);
        if ($trimmed === '' || $trimmed === '-') {
            return $default;
        }

        if (is_numeric($trimmed)) {
            $num = (int) round((float) $trimmed);
            if (isset(self::SAMPLE_UNIT_EXCEL_CODES[$num])) {
                return self::SAMPLE_UNIT_EXCEL_CODES[$num];
            }
        }

        $lower = strtolower($trimmed);
        foreach (self::SAMPLE_UNIT_EXCEL_CODES as $label) {
            if (strtolower($label) === $lower) {
                return $label;
            }
        }

        return $trimmed;
    }

    /**
     * Convert perjadin_unit text (OK/OP) into its numeric Excel code (1=OK, 2=OP).
     */
    public static function perjadinUnitToExcelCode(?string $unit): int
    {
        $clean = strtoupper(trim((string) $unit));
        if ($clean === '2' || str_contains($clean, self::UNIT_OP)) {
            return 2;
        }

        return 1;
    }

    /**
     * Parse perjadin_unit from Excel (supports 1=OK, 2=OP as well as text OK/OP).
     */
    public static function parsePerjadinUnitFromExcel(?string $raw, string $default = self::UNIT_OK): string
    {
        $trimmed = trim((string) $raw);
        if ($trimmed === '' || $trimmed === '-') {
            return $default;
        }

        if (is_numeric($trimmed)) {
            $num = (int) round((float) $trimmed);
            if (isset(self::PERJADIN_UNIT_EXCEL_CODES[$num])) {
                return self::PERJADIN_UNIT_EXCEL_CODES[$num];
            }
        }

        $upper = strtoupper($trimmed);
        if (str_contains($upper, self::UNIT_OP)) {
            return self::UNIT_OP;
        }
        if (str_contains($upper, self::UNIT_OK)) {
            return self::UNIT_OK;
        }

        return $default;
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
        'kode_MAK',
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
        $lower = strtolower(trim((string) $this->origin_location));

        return str_contains($lower, 'wilayah asal') || str_contains($lower, 'wilayah tugas');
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

        // Ambil Wilayah Asal dari Manajemen Pengguna (User::resolved_origin_location)
        $user = User::withTrashed()->find($userId);
        if ($user) {
            $userOrigin = trim((string) $user->resolved_origin_location);
            if ($userOrigin !== '') {
                return $userOrigin;
            }
        }

        if ($this->assignment_id) {
            $assignmentOfficer = AssignmentOfficer::where('assignment_id', $this->assignment_id)
                ->where('user_id', $userId)
                ->first();

            if ($assignmentOfficer) {
                $originLoc = trim((string) $assignmentOfficer->origin_location);
                if ($originLoc !== '' && strtolower($originLoc) !== 'match') {
                    return $originLoc;
                }
            }
        }

        return self::ORIGIN_WILAYAH_TUGAS;
    }

    public static function isPlaceholderDestination(?string $value): bool
    {
        $clean = strtolower(trim((string) $value));

        return $clean === '' || in_array($clean, [
            'wilayah tugas',
            'wilayah tugas lapangan',
            'sesuai wilayah tugas',
            'wilayah tugas masing-masing',
            'wilayah asal masing-masing',
        ], true);
    }

    public function resolvedDestinationSummary(?string $fallback = null): ?string
    {
        $rawDest = trim((string) ($this->destination_location ?? ''));
        if (!self::isPlaceholderDestination($rawDest)) {
            return $rawDest;
        }

        if ($this->assignment_id) {
            $assignment = $this->relationLoaded('assignment')
                ? $this->assignment
                : $this->assignment()->with('assignmentOfficers')->first();

            if ($assignment) {
                $assignmentOfficers = $assignment->relationLoaded('assignmentOfficers')
                    ? $assignment->assignmentOfficers
                    : $assignment->assignmentOfficers()->get();

                $activeOfficers = $assignmentOfficers->where('is_active', true);
                if ($this->relationLoaded('scheduleOfficers') && $this->scheduleOfficers->isNotEmpty()) {
                    $scheduledIds = $this->scheduleOfficers->pluck('user_id')->map(fn ($id) => (int) $id)->all();
                    $matched = $activeOfficers->filter(fn ($ao) => in_array((int) $ao->user_id, $scheduledIds, true));
                    if ($matched->isNotEmpty()) {
                        $activeOfficers = $matched;
                    }
                }

                $destinations = $activeOfficers
                    ->map(fn ($ao) => trim((string) $ao->resolved_destination_location))
                    ->filter(fn ($loc) => $loc !== '')
                    ->unique(fn ($loc) => strtolower($loc))
                    ->values()
                    ->all();

                if (!empty($destinations)) {
                    return implode(', ', $destinations);
                }

                $asgnLoc = trim((string) ($assignment->location ?? ''));
                if ($asgnLoc !== '') {
                    return $asgnLoc;
                }
            }
        }

        if ($rawDest !== '') {
            return $rawDest;
        }

        $rawLoc = trim((string) ($this->location ?? ''));
        if ($rawLoc !== '') {
            return $rawLoc;
        }

        return $fallback;
    }

    public function formattedSkBasisText(): ?string
    {
        $skNum = trim((string) ($this->sk_number ?? ''));
        $skDateFormatted = $this->sk_date
            ? $this->sk_date->copy()->locale('id')->translatedFormat('d F Y')
            : null;

        if ($skNum === '' && $skDateFormatted === null) {
            return null;
        }

        if ($skNum !== '' && stripos($skNum, 'surat ') === 0) {
            $text = rtrim($skNum, '. ');
            if ($skDateFormatted !== null && stripos($text, (string) $skDateFormatted) === false) {
                $text .= " Tanggal {$skDateFormatted}";
            }

            return $text . '.';
        }

        $numPart = $skNum !== '' ? " Nomor {$skNum}" : '';
        $datePart = $skDateFormatted !== null ? " Tanggal {$skDateFormatted}" : '';

        return "Surat Keputusan Kepala Badan Pusat Statistik Kabupaten Kolaka Utara{$numPart}{$datePart}.";
    }

    public function getRouteLocationLabelAttribute(): string
    {
        $dest = $this->resolvedDestinationSummary();
        if ($this->origin_location && $dest) {
            return $this->origin_location . ' → ' . $dest;
        }
        return $dest ?: ($this->origin_location ?: ($this->location ?: '-'));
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
                'destination_location' => $this->resolvedDestinationSummary('Kabupaten Kolaka Utara'),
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
                'destination_location' => $this->resolvedDestinationSummary('Kabupaten Kolaka Utara'),
                'transport_cost' => $this->transport_cost,
                'daily_allowance' => $this->daily_allowance,
                'st_number' => null,
                'st_date' => null,
                'st_subject' => null,
                'st_document_link' => null,
                'sk_number' => $this->sk_number,
                'sk_date' => $this->sk_date?->format('Y-m-d'),
                'sk_subject' => $this->sk_subject,
                'sk_document_link' => $this->sk_document_link,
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
            'destination_location' => $currentSlot?->resolvedDestinationLocation() ?? $this->resolvedDestinationSummary('Kabupaten Kolaka Utara'),
            'transport_cost' => $currentSlot?->resolvedTransportCost() ?? $this->transport_cost,
            'daily_allowance' => $currentSlot?->resolvedDailyAllowance() ?? $this->daily_allowance,
            'st_number' => $currentSlot?->st_number,
            'st_date' => $currentSlot?->st_date?->format('Y-m-d'),
            'st_subject' => $currentSlot?->st_subject,
            'st_document_link' => $currentSlot?->st_document_link,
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

    /**
     * Batasi jadwal hanya untuk petugas yang benar-benar bertugas/dipilih pada jadwal tersebut.
     */
    public function scopeForAssignedOfficer($query, int $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->whereHas('scheduleOfficers', function ($sq) use ($userId) {
                $sq->where('user_id', $userId)
                    ->where('is_active', true);
            })->orWhere(function ($sq) use ($userId) {
                $sq->where('officer_id', $userId)
                    ->where(function ($oq) {
                        $oq->where('officer_status', 'active')
                            ->orWhereNull('officer_status');
                    })
                    ->whereDoesntHave('scheduleOfficers');
            });
        });
    }

    /**
     * Tentukan status jadwal otomatis berdasarkan WAKTU MULAI dan WAKTU SELESAI.
     */
    public static function resolveStatusForDates(mixed $startTime, mixed $endTime = null, ?string $currentStatus = null): string
    {
        if ($currentStatus === 'cancelled') {
            return 'cancelled';
        }

        if (empty($startTime)) {
            return $currentStatus ?: 'scheduled';
        }

        $today = OfficerReport::currentInputDate();
        $startDate = \Carbon\Carbon::parse($startTime)->toDateString();
        $endDate = !empty($endTime) ? \Carbon\Carbon::parse($endTime)->toDateString() : $startDate;

        if ($today < $startDate) {
            return 'scheduled';
        }

        if ($today <= $endDate) {
            return 'in_progress';
        }

        return 'completed';
    }

    /**
     * Sinkronkan status seluruh jadwal aktif (non-cancelled) terhadap tanggal hari ini.
     */
    public static function syncStatusesByDates(): void
    {
        static::where('status', '!=', 'cancelled')
            ->get(['id', 'start_time', 'end_time', 'status'])
            ->each(function (self $schedule) {
                $expected = static::resolveStatusForDates($schedule->start_time, $schedule->end_time, $schedule->status);
                if ($schedule->status !== $expected) {
                    static::where('id', $schedule->id)->update(['status' => $expected]);
                }
            });
    }

    /**
     * Kumpulkan daftar slot jatah perjadin milik petugas yang belum dibuatkan laporan.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public static function pendingOfficerSlotsForUser(int $userId): \Illuminate\Support\Collection
    {
        $schedules = static::with(['assignment.assignmentOfficers.user', 'scheduleOfficers.user', 'reports'])
            ->where(function ($q) use ($userId) {
                $q->whereHas('scheduleOfficers', function ($sq) use ($userId) {
                    $sq->where('user_id', $userId)
                        ->where('is_active', true)
                        ->where('perjadin_quota', '>', 0);
                })
                ->orWhere(function ($sq) use ($userId) {
                    $sq->where('officer_id', $userId)
                        ->whereDoesntHave('scheduleOfficers');
                });
            })
            ->orderByDesc('start_time')
            ->get();

        $todayIso = OfficerReport::currentInputDate();
        $pending = collect();

        foreach ($schedules as $sched) {
            $activeRows = $sched->scheduleOfficers
                ->where('user_id', $userId)
                ->where('is_active', true)
                ->filter(fn (ScheduleOfficer $row) => (int) ($row->perjadin_quota ?? 0) > 0)
                ->sortBy(fn (ScheduleOfficer $row) => sprintf(
                    '%s_%010d',
                    $row->execution_date ? $row->execution_date->format('Y-m-d') : '9999-12-31',
                    (int) $row->id
                ))
                ->values();

            $isLegacy = false;
            if ($activeRows->isEmpty() && $sched->scheduleOfficers->isEmpty() && (int) $sched->officer_id === $userId) {
                $legacyQuota = (int) ($sched->perjadin_quota ?? 1);
                if ($legacyQuota > 0 && $sched->isOfficerActive()) {
                    $isLegacy = true;
                    $legacyRow = new ScheduleOfficer([
                        'schedule_id' => $sched->id,
                        'user_id' => $userId,
                        'perjadin_quota' => $legacyQuota,
                        'perjadin_unit' => $sched->perjadin_unit ?? self::UNIT_OK,
                        'transport_cost' => $sched->transport_cost,
                        'daily_allowance' => $sched->daily_allowance,
                        'sk_number' => $sched->sk_number,
                        'sk_date' => $sched->sk_date,
                        'sk_subject' => $sched->sk_subject,
                        'sk_document_link' => $sched->sk_document_link,
                        'is_active' => true,
                    ]);
                    $activeRows = collect([$legacyRow]);
                }
            }

            if ($activeRows->isEmpty()) {
                continue;
            }

            $usedCount = OfficerReport::where('user_id', $userId)
                ->where(function ($q) use ($sched) {
                    $q->where('schedule_id', $sched->id)
                        ->orWhere(function ($sq) use ($sched) {
                            $sq->whereNull('schedule_id')
                                ->where('activity_title', $sched->title);
                            if ($sched->assignment_id) {
                                $sq->where('assignment_id', $sched->assignment_id);
                            }
                        });
                })
                ->count();

            $totalUserQuota = (int) $activeRows->sum(fn (ScheduleOfficer $r) => max(0, (int) ($r->perjadin_quota ?? 0)));
            $usedRemaining = $usedCount;
            $runningIdx = 0;

            $schedStartIso = $sched->start_time ? $sched->start_time->format('Y-m-d') : null;
            $schedEndIso = $sched->end_time ? $sched->end_time->format('Y-m-d') : null;

            foreach ($activeRows as $slot) {
                $slotQuota = max(0, (int) ($slot->perjadin_quota ?? 0));
                for ($k = 0; $k < $slotQuota; $k++) {
                    $runningIdx++;
                    if ($usedRemaining > 0) {
                        $usedRemaining--;
                        continue;
                    }

                    $unit = strtoupper((string) ($slot->perjadin_unit ?? ($sched->perjadin_unit ?? self::UNIT_OK)));
                    $origin = $sched->resolveOfficerOriginLocation($userId, $isLegacy ? null : $slot);
                    $dest = ($isLegacy ? null : $slot->resolvedDestinationLocation($sched))
                        ?: ($sched->resolvedDestinationSummary('Kabupaten Kolaka Utara') ?: 'Kabupaten Kolaka Utara');
                    $translok = $isLegacy
                        ? (self::normalizePerjadinCosts($unit, $sched->transport_cost, $sched->daily_allowance)['transport_cost'])
                        : $slot->resolvedTransportCost($sched);
                    $daily = $isLegacy
                        ? (self::normalizePerjadinCosts($unit, $sched->transport_cost, $sched->daily_allowance)['daily_allowance'])
                        : $slot->resolvedDailyAllowance($sched);

                    $execDateIso = $slot->execution_date ? $slot->execution_date->format('Y-m-d') : null;
                    $availableFromIso = $execDateIso ?: $schedStartIso;
                    $canSubmitByDate = ($availableFromIso === null) || ($todayIso >= $availableFromIso);

                    $stDateObj = $slot->st_date;
                    $stDateIso = $stDateObj ? $stDateObj->format('Y-m-d') : null;
                    $skDateObj = $slot->sk_date ?? $sched->sk_date;
                    $skDateIso = $skDateObj ? $skDateObj->format('Y-m-d') : null;

                    $narrative = $unit === self::UNIT_OP
                        ? "Perjalanan Dinas Biasa dalam kota lebih dari 8 jam dalam rangka {$sched->title} di {$dest}."
                        : "Perjalanan Dinas Biasa dalam kota sampai dengan 8 jam dalam rangka {$sched->title} di {$dest}.";

                    $pending->push([
                        'schedule_id' => (int) $sched->id,
                        'assignment_id' => $sched->assignment_id ? (int) $sched->assignment_id : null,
                        'assignment_title' => $sched->assignment?->title ?: 'Kegiatan Mandiri',
                        'title' => $sched->title,
                        'slot_number' => $runningIdx,
                        'total_user_quota' => $totalUserQuota,
                        'perjadin_quota' => $totalUserQuota,
                        'used_count' => $usedCount,
                        'remaining_quota' => max(0, $totalUserQuota - $usedCount),
                        'perjadin_unit' => $unit,
                        'transport_cost' => $translok,
                        'daily_allowance' => $daily,
                        'origin_location' => $origin,
                        'destination_location' => $dest,
                        'purpose_narrative' => $narrative,
                        'execution_date_iso' => $execDateIso,
                        'execution_date_label' => $execDateIso ? \Carbon\Carbon::parse($execDateIso)->locale('id')->translatedFormat('d M Y') : null,
                        'start_date' => $sched->start_time ? $sched->start_time->format('d/m/Y') : null,
                        'end_date' => $sched->end_time ? $sched->end_time->format('d/m/Y') : null,
                        'start_date_iso' => $schedStartIso,
                        'end_date_iso' => $schedEndIso,
                        'available_from_iso' => $availableFromIso,
                        'available_from_label' => $availableFromIso ? \Carbon\Carbon::parse($availableFromIso)->locale('id')->translatedFormat('d M Y') : '-',
                        'can_submit_by_date' => $canSubmitByDate,
                        'st_number' => $slot->st_number,
                        'st_date' => $stDateObj ? $stDateObj->locale('id')->translatedFormat('d M Y') : null,
                        'st_date_iso' => $stDateIso,
                        'st_subject' => $slot->st_subject,
                        'st_document_link' => $slot->st_document_link,
                        'sk_number' => $slot->sk_number ?: $sched->sk_number,
                        'sk_date' => $skDateObj ? $skDateObj->locale('id')->translatedFormat('d M Y') : null,
                        'sk_date_iso' => $skDateIso,
                        'sk_subject' => $slot->sk_subject ?: $sched->sk_subject,
                        'sk_document_link' => $slot->sk_document_link ?: $sched->sk_document_link,
                    ]);
                }
            }
        }

        return $pending;
    }
}

