<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OfficerReport extends Model
{
    use HasFactory, SoftDeletes;

    public const LOCAL_TIMEZONE = 'Asia/Makassar';
    public const RECEIPT_REQUIRED_THRESHOLD = 170000;

    protected $fillable = [
        'report_number',
        'user_id',
        'officer_name',
        'officer_nip',
        'id_type',
        'officer_rank',
        'officer_position',
        'basis_dipa',
        'basis_st',
        'st_number',
        'st_date',
        'destination_purpose',
        'duration_text',
        'signing_city',
        'signing_date',
        'signature_path',
        'include_vehicle_statement',
        'expense_items',
        'expense_receipt_path',
        'ppk_name',
        'ppk_nip',
        'assignment_id',
        'schedule_id',
        'activity_date',
        'activity_title',
        'activity_location',
        'origin_location',
        'destination_location',
        'work_description',
        'obstacles',
        'solutions',
        'recommendations',
        'status',
        'is_nominatif',
        'nominatif_at',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $appends = [
        'status_badge',
        'status_label',
        'is_nominatif_marked',
        'display_location',
        'resolved_officer_name',
        'resolved_officer_nik',
        'resolved_officer_rank',
        'resolved_officer_position',
        'resolved_st_text',
        'resolved_basis_st',
        'resolved_signing_date',
        'resolved_expense_items',
        'dpr_expense_items',
        'dpr_total_expense',
        'dpr_total_expense_terbilang',
        'rincian_biaya',
        'kuitansi',
        'transport_expense',
        'total_expense',
        'total_expense_terbilang',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'signing_date' => 'date',
            'st_date' => 'date',
            'reviewed_at' => 'datetime',
            'nominatif_at' => 'datetime',
            'is_nominatif' => 'boolean',
            'include_vehicle_statement' => 'boolean',
            'expense_items' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'schedule_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ReportAttachment::class, 'report_id');
    }

    public static function hasNominatifColumns(): bool
    {
        try {
            return \Illuminate\Support\Facades\Schema::hasColumn('officer_reports', 'is_nominatif');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array<int, int>
     */
    public static function fallbackNominatifIds(): array
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('app_settings')) {
                return [];
            }

            $raw = \Illuminate\Support\Facades\DB::table('app_settings')
                ->where('key', 'nominatif_report_ids')
                ->value('value');
            if (!$raw) {
                return [];
            }

            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return [];
            }

            return array_values(array_unique(array_filter(array_map('intval', $decoded), fn ($v) => $v > 0)));
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @param array<int|string> $reportIds
     * @return array<int, int>
     */
    private static function normalizeNominatifIds(array $reportIds): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $reportIds), fn ($v) => $v > 0)));
    }

    /**
     * @param array<int, int> $ids
     */
    private static function saveFallbackNominatifIds(array $ids): void
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('app_settings')) {
                \Illuminate\Support\Facades\DB::table('app_settings')->updateOrInsert(
                    ['key' => 'nominatif_report_ids'],
                    [
                        'value' => json_encode(array_values($ids)),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }
    }

    public static function markNominatifIds(array $reportIds): void
    {
        $ids = self::normalizeNominatifIds($reportIds);
        if (empty($ids)) {
            return;
        }

        if (self::hasNominatifColumns()) {
            $update = ['is_nominatif' => true];
            try {
                if (\Illuminate\Support\Facades\Schema::hasColumn('officer_reports', 'nominatif_at')) {
                    $update['nominatif_at'] = now();
                }
            } catch (\Throwable $e) {
                // Ignore if nominatif_at missing
            }
            static::whereIn('id', $ids)->update($update);
            return;
        }

        self::saveFallbackNominatifIds(array_values(array_unique(array_merge(self::fallbackNominatifIds(), $ids))));
    }

    public static function unmarkNominatifIds(array $reportIds): int
    {
        $ids = self::normalizeNominatifIds($reportIds);
        if (empty($ids)) {
            return 0;
        }

        if (self::hasNominatifColumns()) {
            $update = ['is_nominatif' => false];
            try {
                if (\Illuminate\Support\Facades\Schema::hasColumn('officer_reports', 'nominatif_at')) {
                    $update['nominatif_at'] = null;
                }
            } catch (\Throwable $e) {
                // Ignore if nominatif_at missing
            }

            return static::whereIn('id', $ids)
                ->where('is_nominatif', true)
                ->update($update);
        }

        $current = self::fallbackNominatifIds();
        $remaining = array_values(array_diff($current, $ids));
        $removedCount = count($current) - count($remaining);
        if ($removedCount > 0) {
            self::saveFallbackNominatifIds($remaining);
        }

        return $removedCount;
    }

    public function getIsNominatifMarkedAttribute(): bool
    {
        if (!empty($this->attributes['is_nominatif'])) {
            return true;
        }

        if (self::hasNominatifColumns()) {
            return false;
        }

        return in_array((int) $this->id, self::fallbackNominatifIds(), true);
    }

    public function scopeWhereNominatifMarked($query, bool $marked = true)
    {
        if (self::hasNominatifColumns()) {
            return $marked
                ? $query->where('is_nominatif', true)
                : $query->where(function ($q) {
                    $q->where('is_nominatif', false)->orWhereNull('is_nominatif');
                });
        }

        $ids = self::fallbackNominatifIds();
        if ($marked) {
            return empty($ids) ? $query->whereRaw('1 = 0') : $query->whereIn('id', $ids);
        }

        return empty($ids) ? $query : $query->whereNotIn('id', $ids);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getSavedNominatifBatches(): array
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('app_settings')) {
                return [];
            }

            $raw = \Illuminate\Support\Facades\DB::table('app_settings')
                ->where('key', 'nominatif_saved_batches')
                ->value('value');
            if (!$raw) {
                return [];
            }

            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return [];
            }

            $batches = array_values(array_filter($decoded, fn ($b) => is_array($b) && !empty($b['id'])));
            usort($batches, fn ($a, $b) => strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? '')));

            return $batches;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @param array<int, array<string, mixed>> $batches
     */
    private static function persistSavedNominatifBatches(array $batches): void
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('app_settings')) {
                \Illuminate\Support\Facades\DB::table('app_settings')->updateOrInsert(
                    ['key' => 'nominatif_saved_batches'],
                    [
                        'value' => json_encode(array_values($batches)),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function saveNominatifBatch(array $payload): array
    {
        $reportIds = self::normalizeNominatifIds($payload['report_ids'] ?? []);
        self::markNominatifIds($reportIds);

        $batches = self::getSavedNominatifBatches();
        $batchId = trim((string) ($payload['id'] ?? ''));
        $nowIso = now()->toISOString();

        $existingIndex = null;
        if ($batchId !== '') {
            foreach ($batches as $i => $existing) {
                if (($existing['id'] ?? '') === $batchId) {
                    $existingIndex = $i;
                    break;
                }
            }
        } else {
            $batchId = 'nom_' . bin2hex(random_bytes(6));
        }

        $record = [
            'id' => $batchId,
            'schedule_id' => !empty($payload['schedule_id']) ? (int) $payload['schedule_id'] : null,
            'report_ids' => $reportIds,
            'meta' => is_array($payload['meta'] ?? null) ? $payload['meta'] : [],
            'rows' => is_array($payload['rows'] ?? null) ? $payload['rows'] : [],
            'created_by' => $existingIndex !== null
                ? ($batches[$existingIndex]['created_by'] ?? ($payload['created_by'] ?? null))
                : ($payload['created_by'] ?? null),
            'created_at' => $existingIndex !== null
                ? ($batches[$existingIndex]['created_at'] ?? $nowIso)
                : $nowIso,
            'updated_at' => $nowIso,
        ];

        if ($existingIndex !== null) {
            $batches[$existingIndex] = $record;
        } else {
            array_unshift($batches, $record);
        }

        self::persistSavedNominatifBatches($batches);

        return $record;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findSavedNominatifBatch(string $batchId): ?array
    {
        foreach (self::getSavedNominatifBatches() as $batch) {
            if (($batch['id'] ?? '') === $batchId) {
                return $batch;
            }
        }

        return null;
    }

    public static function deleteSavedNominatifBatch(string $batchId, bool $unmarkExclusive = true): bool
    {
        $batches = self::getSavedNominatifBatches();
        $target = null;
        $remaining = [];

        foreach ($batches as $batch) {
            if (($batch['id'] ?? '') === $batchId) {
                $target = $batch;
                continue;
            }
            $remaining[] = $batch;
        }

        if ($target === null) {
            return false;
        }

        self::persistSavedNominatifBatches($remaining);

        if ($unmarkExclusive) {
            $stillUsedIds = [];
            foreach ($remaining as $batch) {
                foreach (self::normalizeNominatifIds($batch['report_ids'] ?? []) as $rid) {
                    $stillUsedIds[$rid] = true;
                }
            }
            $exclusiveIds = array_values(array_filter(
                self::normalizeNominatifIds($target['report_ids'] ?? []),
                fn (int $rid) => !isset($stillUsedIds[$rid])
            ));
            if (!empty($exclusiveIds)) {
                self::unmarkNominatifIds($exclusiveIds);
            }
        }

        return true;
    }

    /**
     * Cari daftar Nominatif tersimpan yang memiliki laporan baru di-ACC & masih bertanda Nominatif.
     *
     * @param array<int|string> $approvedReportIds
     * @return array<int, array<string, mixed>>
     */
    public static function findReadyNominatifBatchesForReportIds(array $approvedReportIds): array
    {
        $ids = self::normalizeNominatifIds($approvedReportIds);
        if (empty($ids)) {
            return [];
        }

        $ready = [];
        foreach (self::getSavedNominatifBatches() as $batch) {
            $batchIds = self::normalizeNominatifIds($batch['report_ids'] ?? []);
            if (empty(array_intersect($ids, $batchIds))) {
                continue;
            }

            $reports = static::whereIn('id', $batchIds)->get();
            $readyCount = $reports->filter(fn (self $r) => $r->status === 'approved' && $r->is_nominatif_marked)->count();
            if ($readyCount > 0) {
                $ready[] = [
                    'id' => $batch['id'],
                    'title_text' => (string) ($batch['meta']['title_text'] ?? 'Daftar Nominatif'),
                    'ready_count' => $readyCount,
                    'total_count' => count($batchIds),
                ];
            }
        }

        return $ready;
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'bg-secondary',
            'submitted' => 'bg-info',
            'reviewing' => 'bg-primary',
            'revision_needed' => 'bg-warning text-dark',
            'approved' => 'bg-success',
            default => 'bg-secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'submitted' => 'Diajukan',
            'reviewing' => 'Dalam Pemeriksaan',
            'revision_needed' => 'Perlu Revisi',
            'approved' => 'Disetujui',
            default => ucfirst($this->status),
        };
    }

    public function getDisplayLocationAttribute(): string
    {
        if (!empty($this->activity_location)) {
            return $this->activity_location;
        }

        if ($this->assignment && !empty($this->assignment->location)) {
            return $this->assignment->location;
        }

        return 'Kabupaten Kolaka Utara';
    }

    public function getResolvedOfficerNameAttribute(): string
    {
        return $this->officer_name ?: ($this->user?->name ?: '-');
    }

    public function getResolvedOfficerNikAttribute(): string
    {
        if (!empty($this->officer_nip) && $this->officer_nip !== '-') {
            return $this->officer_nip;
        }

        return $this->user?->nik ?: '-';
    }

    public function getResolvedOfficerRankAttribute(): string
    {
        $rawRank = trim((string) ($this->officer_rank ?? ''));
        if ($rawRank !== '' && $rawRank !== '-') {
            return $rawRank;
        }

        $userRank = trim((string) ($this->user?->rank ?? ''));
        if ($userRank !== '' && $userRank !== '-') {
            return $userRank;
        }

        return '-';
    }

    public function getResolvedOfficerPositionAttribute(): string
    {
        $ownerRole = $this->user?->role;
        $isPegawaiOwner = in_array($ownerRole, ['pegawai', 'admin'], true);

        $rawPos = trim((string) ($this->officer_position ?? ''));
        if (!$isPegawaiOwner && $rawPos !== '' && $rawPos !== '-' && User::isMitraPosition($rawPos, $ownerRole)) {
            return User::DEFAULT_MITRA_POSITION;
        }

        $genericFallbacks = [
            User::DEFAULT_PEGAWAI_POSITION,
            'Mitra BPS Kabupaten Kolaka Utara',
            'Mitra Pendataan',
        ];
        if ($rawPos !== '' && $rawPos !== '-' && !in_array($rawPos, $genericFallbacks, true)) {
            return $rawPos;
        }

        $userPos = trim((string) ($this->user?->position ?? ''));
        if ($userPos !== '' && $userPos !== '-') {
            if (!$isPegawaiOwner && User::isMitraPosition($userPos, $ownerRole)) {
                return User::DEFAULT_MITRA_POSITION;
            }
            return $userPos;
        }

        if ($rawPos !== '' && $rawPos !== '-') {
            if (!$isPegawaiOwner && User::isMitraPosition($rawPos, $ownerRole)) {
                return User::DEFAULT_MITRA_POSITION;
            }
            return $rawPos;
        }

        return $isPegawaiOwner
            ? User::DEFAULT_PEGAWAI_POSITION
            : User::DEFAULT_MITRA_POSITION;
    }

    public function resolveLinkedScheduleSlot(): ?ScheduleOfficer
    {
        if (!$this->schedule_id || !$this->user_id) {
            return null;
        }

        $slots = ($this->relationLoaded('schedule') && $this->schedule && $this->schedule->relationLoaded('scheduleOfficers'))
            ? $this->schedule->scheduleOfficers->where('user_id', (int) $this->user_id)
            : ScheduleOfficer::where('schedule_id', $this->schedule_id)
                ->where('user_id', $this->user_id)
                ->get();

        if ($slots->isEmpty()) {
            return null;
        }

        $orderedSlots = $slots->where('is_active', true)
            ->filter(fn (ScheduleOfficer $row) => (int) ($row->perjadin_quota ?? 0) > 0)
            ->sortBy(fn (ScheduleOfficer $row) => sprintf(
                '%s_%010d',
                $row->execution_date ? $row->execution_date->format('Y-m-d') : '9999-12-31',
                (int) $row->id
            ))
            ->values();

        if ($orderedSlots->isEmpty()) {
            $orderedSlots = $slots->sortBy('id')->values();
        }

        $reportIdx = 0;
        if ($this->id) {
            $reportIds = static::where('schedule_id', $this->schedule_id)
                ->where('user_id', $this->user_id)
                ->orderBy('id')
                ->pluck('id')
                ->values();
            $foundIdx = $reportIds->search((int) $this->id);
            if ($foundIdx !== false) {
                $reportIdx = (int) $foundIdx;
            }
        }

        return $orderedSlots->get(min($reportIdx, $orderedSlots->count() - 1));
    }

    public function getResolvedStDetailsAttribute(): array
    {
        $slot = $this->resolveLinkedScheduleSlot();
        $slotStNum = trim((string) ($slot?->st_number ?? ''));
        $slotStDate = $slot?->st_date;

        $repStNum = trim((string) ($this->st_number ?? ''));
        $defaultStNum = trim((string) (self::getMasterBasisSettings()['st_number'] ?? ''));
        $asgnStNum = trim((string) ($this->assignment?->st_number ?? ''));

        $isGenericOrEmpty = ($repStNum === '')
            || ($defaultStNum !== '' && $repStNum === $defaultStNum)
            || ($asgnStNum !== '' && $repStNum === $asgnStNum)
            || str_starts_with($repStNum, 'B-1812/74080/HM.300/');

        if ($slotStNum !== '' && $isGenericOrEmpty) {
            $resolvedNum = $slotStNum;
            $resolvedDateObj = $slotStDate ?? $this->st_date ?? $this->activity_date;
        } else {
            $fallbackNum = 'B-1812/74080/HM.300/' . ($this->activity_date ? $this->activity_date->format('Y') : date('Y'));
            $resolvedNum = $repStNum !== ''
                ? $repStNum
                : ($slotStNum !== '' ? $slotStNum : ($asgnStNum !== '' ? $asgnStNum : $fallbackNum));
            $resolvedDateObj = ($slotStDate && (!$this->st_date || $isGenericOrEmpty))
                ? $slotStDate
                : ($this->st_date ?? $slotStDate ?? $this->activity_date);
        }

        $dateIso = $resolvedDateObj
            ? \Carbon\Carbon::parse($resolvedDateObj)->format('Y-m-d')
            : date('Y-m-d');
        $dateIndo = \Carbon\Carbon::parse($dateIso)->locale('id')->translatedFormat('d F Y');

        return [
            'st_number' => $resolvedNum,
            'st_date_iso' => $dateIso,
            'st_date_formatted' => $dateIndo,
            'basis_st' => self::formatBasisSt($resolvedNum, $dateIso),
            'st_text' => "Surat Tugas Nomor {$resolvedNum} Tanggal {$dateIndo}",
            'has_slot_override' => $slotStNum !== '' && $isGenericOrEmpty,
        ];
    }

    public function getResolvedStTextAttribute(): string
    {
        $details = $this->resolved_st_details;
        if (!empty($details['has_slot_override']) || !empty($this->st_number)) {
            return $details['st_text'];
        }

        if (!empty($this->basis_st)) {
            return rtrim($this->basis_st, '.');
        }

        return $details['st_text'];
    }

    public function getResolvedBasisStAttribute(): string
    {
        $details = $this->resolved_st_details;
        if (!empty($details['has_slot_override']) || !empty($this->st_number)) {
            return $details['basis_st'];
        }

        if (!empty($this->basis_st)) {
            return $this->basis_st;
        }

        return $details['basis_st'];
    }

    /**
     * Resolve local date string for automatic report input/submission timestamp.
     */
    public static function currentInputDate(): string
    {
        return now(self::LOCAL_TIMEZONE)->toDateString();
    }

    /**
     * Use explicit signing date if present, otherwise default to the date the report was inputted.
     */
    public function getResolvedSigningDateAttribute(): string
    {
        if ($this->signing_date) {
            return $this->signing_date->toDateString();
        }

        if ($this->created_at) {
            return $this->created_at->copy()->timezone(self::LOCAL_TIMEZONE)->toDateString();
        }

        return self::currentInputDate();
    }

    public function resolveOriginLocation(?ScheduleOfficer $slot = null): string
    {
        $rawOrigin = trim((string) ($this->origin_location ?: ''));
        if ($rawOrigin !== '' && !str_contains(strtolower($rawOrigin), 'wilayah asal') && !str_contains(strtolower($rawOrigin), 'wilayah tugas')) {
            return $rawOrigin;
        }

        if ($this->schedule) {
            $resolvedSlot = $slot ?? ($this->user_id ? $this->schedule->getOfficerQuotaRecord((int) $this->user_id) : null);
            return $this->user_id
                ? $this->schedule->resolveOfficerOriginLocation((int) $this->user_id, $resolvedSlot)
                : ($this->schedule->origin_location ?: Schedule::ORIGIN_KANTOR_BPS);
        }

        return $this->user?->resolved_origin_location ?: Schedule::ORIGIN_KANTOR_BPS;
    }

    public function getResolvedExpenseItemsAttribute(): array
    {
        if (!empty($this->expense_items) && is_array($this->expense_items)) {
            $items = array_values(array_filter($this->expense_items, function ($item) {
                return !empty($item['description']) || (isset($item['amount']) && (int) $item['amount'] > 0);
            }));
            if (!empty($items)) {
                return array_map(fn ($item) => [
                    'description' => $item['description'] ?? '-',
                    'amount' => (int) ($item['amount'] ?? 0),
                ], $items);
            }
        }

        if ($this->schedule) {
            $slot = $this->user_id ? $this->schedule->getOfficerQuotaRecord((int) $this->user_id) : null;
            $unit = strtoupper((string) ($slot?->perjadin_unit ?? $this->schedule->perjadin_unit ?? ''));
            if (in_array($unit, [Schedule::UNIT_OK, Schedule::UNIT_OP], true)) {
                $originLoc = $this->resolveOriginLocation($slot);
                $destLoc = trim((string) ($this->destination_location ?: ($slot?->resolvedDestinationLocation($this->schedule) ?? ($this->display_location ?: 'Lokasi Tugas'))));
                $transport = $slot?->resolvedTransportCost($this->schedule)
                    ?? $this->schedule->transport_cost
                    ?? Schedule::DEFAULT_TRANSPORT_COST;

                $scheduleItems = [
                    [
                        'description' => "Biaya translok dari {$originLoc} ke {$destLoc} (P.P.) selama 1 hari",
                        'amount' => (int) $transport,
                    ],
                ];

                if ($unit === Schedule::UNIT_OP) {
                    $daily = $slot?->resolvedDailyAllowance($this->schedule)
                        ?? $this->schedule->daily_allowance
                        ?? Schedule::DEFAULT_DAILY_ALLOWANCE;
                    $scheduleItems[] = [
                        'description' => 'Uang harian perjalanan dinas dalam kota lebih dari 8 jam (1 hari)',
                        'amount' => (int) $daily,
                    ];
                }

                return $scheduleItems;
            }
        }

        $origin = $this->display_location ?: 'Lokasi Tugas';
        return [
            [
                'description' => "Biaya transport dari {$origin} ke Kantor BPS Kabupaten Kolaka Utara (P.P.) selama 1 hari",
                'amount' => 50000,
            ],
        ];
    }

    public static function isDailyAllowanceDescription(?string $description): bool
    {
        $desc = strtolower(trim((string) ($description ?? '')));

        return str_contains($desc, 'uang harian')
            && !str_contains($desc, 'translok')
            && !str_contains($desc, 'transport');
    }

    /**
     * Daftar Pengeluaran Riil hanya memuat komponen biaya translok/transport (tanpa Uang Harian).
     *
     * @param array<int, array{description?: string, amount?: int|float|string}> $items
     * @return array<int, array{description: string, amount: int}>
     */
    public static function filterDprExpenseItems(array $items): array
    {
        return array_values(array_map(
            fn ($item) => [
                'description' => (string) ($item['description'] ?? '-'),
                'amount' => max(0, (int) ($item['amount'] ?? 0)),
            ],
            array_filter($items, fn ($item) => !self::isDailyAllowanceDescription($item['description'] ?? ''))
        ));
    }

    public function getDprExpenseItemsAttribute(): array
    {
        return self::filterDprExpenseItems($this->resolved_expense_items);
    }

    public function getDprTotalExpenseAttribute(): int
    {
        return array_sum(array_column($this->dpr_expense_items, 'amount'));
    }

    public function getDprTotalExpenseTerbilangAttribute(): string
    {
        return self::terbilang($this->dpr_total_expense) . ' Rupiah';
    }

    public function getRincianBiayaAttribute(): array
    {
        $items = $this->resolved_expense_items;
        $transportCost = 0;
        $dailyAllowance = 0;

        foreach ($items as $item) {
            $desc = (string) ($item['description'] ?? '');
            $amt = max(0, (int) ($item['amount'] ?? 0));
            if (self::isDailyAllowanceDescription($desc)) {
                $dailyAllowance += $amt;
            } else {
                $transportCost += $amt;
            }
        }

        $slot = $this->resolveLinkedScheduleSlot();
        $unit = strtoupper(trim((string) ($slot?->perjadin_unit ?? $this->schedule?->perjadin_unit ?? '')));
        $isOp = ($unit === Schedule::UNIT_OP) || ($dailyAllowance > 0);
        if (!$isOp) {
            $dailyAllowance = 0;
        }

        $totalAmount = $transportCost + $dailyAllowance;
        $stDetails = $this->resolved_st_details;
        $actDateObj = ($this->activity_date ? \Carbon\Carbon::parse($this->activity_date) : now())->locale('id');

        $durationDays = 1;
        if (preg_match('/(\d+)/', (string) ($this->duration_text ?? ''), $m)) {
            $durationDays = max(1, (int) $m[1]);
        }

        $ownerRole = $this->user?->role;
        $isOrganik = in_array($ownerRole, ['pegawai', 'admin'], true);
        if (!$isOrganik && $ownerRole === null) {
            $rankFallback = trim((string) ($this->officer_rank ?? ''));
            $isOrganik = $rankFallback !== '' && $rankFallback !== '-' && !User::isMitraPosition($this->officer_position);
        }

        if ($isOrganik) {
            $rankVal = trim((string) $this->resolved_officer_rank);
            $posVal = trim((string) $this->resolved_officer_position);
            $hasRank = $rankVal !== '' && $rankVal !== '-';
            $hasPos = $posVal !== '' && $posVal !== '-';

            if ($hasRank && $hasPos) {
                $rankAndPosition = "{$rankVal} / {$posVal}";
            } elseif ($hasRank) {
                $rankAndPosition = $rankVal;
            } elseif ($hasPos) {
                $rankAndPosition = $posVal;
            } else {
                $rankAndPosition = '-';
            }
        } else {
            $rankAndPosition = '-';
        }

        return [
            'st_number' => $stDetails['st_number'] ?? '-',
            'st_date_formatted' => $stDetails['st_date_formatted'] ?? '-',
            'officer_name' => $this->resolved_officer_name,
            'rank_and_position' => $rankAndPosition,
            'destination' => $this->display_location ?: '-',
            'duration_text' => "{$durationDays} hari ({$actDateObj->translatedFormat('j F Y')})",
            'duration_days' => $durationDays,
            'is_op' => $isOp,
            'transport_amount' => $transportCost,
            'daily_allowance_amount' => $dailyAllowance,
            'daily_allowance_rate' => $durationDays > 0 ? (int) round($dailyAllowance / $durationDays) : $dailyAllowance,
            'total_amount' => $totalAmount,
            'total_terbilang' => self::terbilang($totalAmount) . ' Rupiah',
            'treasurer_name' => 'Nasrullah, A.Md.Stat.',
            'treasurer_nip' => '199406092022031007',
        ];
    }

    public function getKuitansiAttribute(): array
    {
        $rb = $this->rincian_biaya;
        $actDateObj = ($this->activity_date ? \Carbon\Carbon::parse($this->activity_date) : now())->locale('id');
        $actDateFormatted = $actDateObj->translatedFormat('j F Y');
        $budgetYear = (int) $actDateObj->format('Y');
        $durationDays = (int) ($rb['duration_days'] ?? 1);

        $slot = $this->resolveLinkedScheduleSlot();
        $originLoc = $this->resolveOriginLocation($slot);
        $destLoc = trim((string) ($this->destination_location ?: ($slot?->resolvedDestinationLocation($this->schedule) ?? ($this->display_location ?: 'Lokasi Tugas'))));

        $rawPurpose = trim((string) ($this->destination_purpose ?? ''));
        $basePurpose = $rawPurpose !== ''
            ? rtrim($rawPurpose, '.')
            : ("Perjalanan Dinas Biasa dalam kota dalam rangka {$this->activity_title} di {$destLoc}");

        $paymentDesc = str_contains(strtolower($basePurpose), 'selama ')
            ? $basePurpose
            : "{$basePurpose} selama {$durationDays} hari tanggal {$actDateFormatted}";

        return [
            'budget_year' => $budgetYear,
            'mak_code' => trim((string) ($this->schedule?->kode_MAK ?? '')),
            'cash_voucher_no' => '',
            'received_from' => 'Kuasa Pengguna Anggaran Badan Pusat Statistik Kabupaten Kolaka Utara',
            'total_amount' => (int) ($rb['total_amount'] ?? 0),
            'total_terbilang' => (string) ($rb['total_terbilang'] ?? 'Nol Rupiah'),
            'payment_description' => $paymentDesc,
            'st_number' => (string) ($rb['st_number'] ?? '-'),
            'st_date_formatted' => (string) ($rb['st_date_formatted'] ?? '-'),
            'route_text' => "{$originLoc} ke {$destLoc}, pada tanggal {$actDateFormatted}",
            'treasurer_name' => (string) ($rb['treasurer_name'] ?? 'Nasrullah, A.Md.Stat.'),
            'treasurer_nip' => (string) ($rb['treasurer_nip'] ?? '199406092022031007'),
        ];
    }

    public static function sumTransportExpenseItems(array $items): int
    {
        $transportSum = 0;
        $hasExplicitTransport = false;
        $nonDailySum = 0;

        foreach ($items as $item) {
            $desc = strtolower(trim((string) ($item['description'] ?? '')));
            $amt = max(0, (int) ($item['amount'] ?? 0));

            $isDailyAllowance = self::isDailyAllowanceDescription($desc);

            if (str_contains($desc, 'translok') || str_contains($desc, 'transport')) {
                $hasExplicitTransport = true;
                $transportSum += $amt;
            }

            if (!$isDailyAllowance) {
                $nonDailySum += $amt;
            }
        }

        return $hasExplicitTransport ? $transportSum : $nonDailySum;
    }

    public function getTransportExpenseAttribute(): int
    {
        return self::sumTransportExpenseItems($this->resolved_expense_items);
    }

    public function getTotalExpenseAttribute(): int
    {
        return array_sum(array_column($this->resolved_expense_items, 'amount'));
    }

    public function requiresExpenseReceipt(): bool
    {
        return $this->transport_expense > self::RECEIPT_REQUIRED_THRESHOLD;
    }

    public function hasMissingRequiredReceipt(): bool
    {
        return $this->requiresExpenseReceipt() && empty($this->expense_receipt_path);
    }

    public function getTotalExpenseTerbilangAttribute(): string
    {
        return self::terbilang($this->total_expense) . ' Rupiah';
    }

    public static function terbilang(int $angka): string
    {
        $angka = abs($angka);
        if ($angka === 0) {
            return 'Nol';
        }

        $bilangan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if ($angka < 12) {
            return $bilangan[$angka];
        }
        if ($angka < 20) {
            return $bilangan[$angka - 10] . ' Belas';
        }
        if ($angka < 100) {
            $rest = $angka % 10;
            return $bilangan[(int) ($angka / 10)] . ' Puluh' . ($rest ? ' ' . self::terbilang($rest) : '');
        }
        if ($angka < 200) {
            $rest = $angka - 100;
            return 'Seratus' . ($rest ? ' ' . self::terbilang($rest) : '');
        }
        if ($angka < 1000) {
            $rest = $angka % 100;
            return $bilangan[(int) ($angka / 100)] . ' Ratus' . ($rest ? ' ' . self::terbilang($rest) : '');
        }
        if ($angka < 2000) {
            $rest = $angka - 1000;
            return 'Seribu' . ($rest ? ' ' . self::terbilang($rest) : '');
        }
        if ($angka < 1000000) {
            $rest = $angka % 1000;
            return self::terbilang((int) ($angka / 1000)) . ' Ribu' . ($rest ? ' ' . self::terbilang($rest) : '');
        }
        if ($angka < 1000000000) {
            $rest = $angka % 1000000;
            return self::terbilang((int) ($angka / 1000000)) . ' Juta' . ($rest ? ' ' . self::terbilang($rest) : '');
        }

        $rest = $angka % 1000000000;
        return self::terbilang((int) ($angka / 1000000000)) . ' Miliar' . ($rest ? ' ' . self::terbilang($rest) : '');
    }

    public static function formatBasisSt(?string $stNumber, ?string $stDate): string
    {
        $num = trim((string) $stNumber) ?: ('B-1812/74080/HM.300/' . date('Y'));
        try {
            $dateStr = !empty($stDate)
                ? \Carbon\Carbon::parse($stDate)->locale('id')->translatedFormat('d F Y')
                : now()->locale('id')->translatedFormat('d F Y');
        } catch (\Throwable $e) {
            $dateStr = now()->locale('id')->translatedFormat('d F Y');
        }

        return "Surat Tugas Kepala Badan Pusat Statistik Kabupaten Kolaka Utara Nomor {$num} Tanggal {$dateStr}.";
    }

    public static function getMasterBasisSettings(): array
    {
        $year = date('Y');
        $defaults = [
            'basis_dipa' => "DIPA Satuan Kerja Badan Pusat Statistik Kabupaten Kolaka Utara Tahun Anggaran {$year} Nomor SP DIPA-054.01.2.667477/{$year} tanggal 1 Desember " . ($year - 1) . ".",
            'st_number' => "B-1812/74080/HM.300/{$year}",
            'st_date' => date('Y-m-d'),
            'basis_st' => self::formatBasisSt("B-1812/74080/HM.300/{$year}", date('Y-m-d')),
        ];

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('app_settings')) {
                $raw = \Illuminate\Support\Facades\DB::table('app_settings')
                    ->where('key', 'perjadin_basis_defaults')
                    ->value('value');
                if ($raw) {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $merged = array_merge($defaults, array_filter($decoded, fn ($v) => $v !== null && $v !== ''));
                        if (empty($decoded['basis_st']) && (!empty($decoded['st_number']) || !empty($decoded['st_date']))) {
                            $merged['basis_st'] = self::formatBasisSt($merged['st_number'], $merged['st_date']);
                        }
                        return $merged;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fallback to defaults if migrations are mid-flight
        }

        return $defaults;
    }

    public static function saveMasterBasisSettings(array $data): array
    {
        $payload = [
            'basis_dipa' => trim((string) ($data['basis_dipa'] ?? '')),
            'st_number' => trim((string) ($data['st_number'] ?? '')),
            'st_date' => !empty($data['st_date']) ? substr((string) $data['st_date'], 0, 10) : date('Y-m-d'),
            'basis_st' => trim((string) ($data['basis_st'] ?? '')),
        ];

        if ($payload['basis_st'] === '' && $payload['st_number'] !== '') {
            $payload['basis_st'] = self::formatBasisSt($payload['st_number'], $payload['st_date']);
        }

        \Illuminate\Support\Facades\DB::table('app_settings')->updateOrInsert(
            ['key' => 'perjadin_basis_defaults'],
            [
                'value' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return $payload;
    }

    public static function resolveAuthoritativeBasis(
        ?Assignment $assignment = null,
        ?string $fallbackDate = null,
        ?Schedule $schedule = null,
        ?ScheduleOfficer $scheduleOfficer = null
    ): array {
        $master = self::getMasterBasisSettings();

        $basisDipa = ($schedule && !empty($schedule->basis_dipa))
            ? $schedule->basis_dipa
            : (($assignment && !empty($assignment->basis_dipa))
                ? $assignment->basis_dipa
                : $master['basis_dipa']);

        $slotStNumber = trim((string) ($scheduleOfficer?->st_number ?? ''));
        $slotStDate = $scheduleOfficer?->st_date?->format('Y-m-d');

        if ($slotStNumber !== '' || $slotStDate !== null) {
            $stNumber = $slotStNumber !== ''
                ? $slotStNumber
                : (($assignment && !empty($assignment->st_number)) ? $assignment->st_number : $master['st_number']);

            $stDate = $slotStDate
                ?? (($assignment && !empty($assignment->st_date))
                    ? $assignment->st_date->format('Y-m-d')
                    : (!empty($master['st_date']) ? $master['st_date'] : ($fallbackDate ?: date('Y-m-d'))));

            $basisSt = self::formatBasisSt($stNumber, $stDate);
        } else {
            $stNumber = ($assignment && !empty($assignment->st_number))
                ? $assignment->st_number
                : $master['st_number'];

            $stDate = ($assignment && !empty($assignment->st_date))
                ? $assignment->st_date->format('Y-m-d')
                : (!empty($master['st_date']) ? $master['st_date'] : ($fallbackDate ?: date('Y-m-d')));

            if ($assignment && !empty($assignment->basis_st)) {
                $basisSt = $assignment->basis_st;
            } elseif ($assignment && (!empty($assignment->st_number) || !empty($assignment->st_date))) {
                $basisSt = self::formatBasisSt($stNumber, $stDate);
            } elseif (!empty($master['basis_st'])) {
                $basisSt = $master['basis_st'];
            } else {
                $basisSt = self::formatBasisSt($stNumber, $stDate);
            }
        }

        return [
            'basis_dipa' => $basisDipa,
            'st_number' => $stNumber,
            'st_date' => $stDate,
            'basis_st' => $basisSt,
        ];
    }

    public function canBeDownloadedByOfficer(?User $actor = null): bool
    {
        $owner = $actor ?? $this->user;

        return $this->status === 'approved' || (bool) $owner?->isPegawai();
    }

    public static function buildExpenseItems(array $descriptions, array $amounts): array
    {
        $items = [];

        foreach ($descriptions as $idx => $desc) {
            $cleanDesc = trim((string) $desc);
            $amount = isset($amounts[$idx]) ? (int) preg_replace('/[^0-9]/', '', (string) $amounts[$idx]) : 0;
            if ($cleanDesc !== '' || $amount > 0) {
                $items[] = [
                    'description' => $cleanDesc ?: 'Biaya transport perjalanan dinas',
                    'amount' => $amount,
                ];
            }
        }

        return $items;
    }

    public static function sumExpenseItems(array $items): int
    {
        return array_sum(array_column($items, 'amount'));
    }

    public static function storeUploadedExpenseReceipt(\Illuminate\Http\Request $request, ?string $existingPath = null): ?string
    {
        if (!$request->hasFile('expense_receipt')) {
            return $existingPath;
        }

        if ($existingPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($existingPath)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($existingPath);
        }

        return $request->file('expense_receipt')->store('reports/receipts', 'public');
    }

    public function deleteAttachmentsByIds(array $ids): void
    {
        $cleanIds = array_filter($ids);
        if (empty($cleanIds)) {
            return;
        }

        $attachments = ReportAttachment::where('report_id', $this->id)
            ->whereIn('id', $cleanIds)
            ->get();

        foreach ($attachments as $att) {
            if ($att->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($att->file_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($att->file_path);
            }
            $att->delete();
        }
    }

    public function notifyOfficerDecision(?int $adminId = null): void
    {
        if (!$this->user_id || !in_array($this->status, ['approved', 'revision_needed'], true)) {
            return;
        }

        $title = $this->status === 'approved'
            ? "Laporan Perjadin Disetujui (ACC): {$this->activity_title}"
            : "Perlu Revisi Laporan Perjadin: {$this->activity_title}";

        $message = $this->status === 'approved'
            ? "Laporan perjalanan dinas '{$this->activity_title}' ({$this->report_number}) telah di-ACC oleh Administrator. File PDF resmi sekarang sudah dapat diunduh."
            : "Laporan perjalanan dinas '{$this->activity_title}' ({$this->report_number}) dikembalikan Administrator untuk diperbaiki."
                . ($this->admin_notes ? " Catatan Admin: {$this->admin_notes}" : '');

        OfficerNotice::create([
            'user_id' => $this->user_id,
            'sender_id' => $adminId ?? \Illuminate\Support\Facades\Auth::id(),
            'type' => $this->status === 'approved' ? 'report_approved' : 'report_revision',
            'title' => $title,
            'message' => $message,
            'is_read' => false,
        ]);
    }

    /**
     * Hasilkan nomor laporan unik (LAP/YYYY/0001) dengan memperhitungkan data soft-delete dan celah urutan.
     */
    public static function generateUniqueReportNumber(?string $year = null): string
    {
        $targetYear = $year ?: now()->format('Y');
        $prefix = "LAP/{$targetYear}/";

        $existingNumbers = static::withTrashed()
            ->where('report_number', 'like', $prefix . '%')
            ->pluck('report_number');

        $maxSeq = 0;
        foreach ($existingNumbers as $num) {
            if (preg_match('/\/(\d+)$/', (string) $num, $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $candidate = sprintf('%s%04d', $prefix, $nextSeq);
            $exists = static::withTrashed()->where('report_number', $candidate)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * Hapus laporan perjadin secara permanen dari database beserta relasi turunannya
     * agar tidak meninggalkan data arsip soft-delete maupun bentrok nomor laporan.
     */
    public function forceDeleteWithCleanup(): void
    {
        $id = (int) $this->id;

        \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            AdminNotification::where('report_id', $id)->delete();
            $this->attachments()->delete();
            $this->forceDelete();
        });

        self::removeReportIdFromNominatifRecords($id);
    }

    private static function removeReportIdFromNominatifRecords(int $reportId): void
    {
        $fallbackIds = self::fallbackNominatifIds();
        $remainingIds = array_values(array_filter($fallbackIds, fn (int $rid) => $rid !== $reportId));
        if (count($remainingIds) !== count($fallbackIds)) {
            self::saveFallbackNominatifIds($remainingIds);
        }

        $batches = self::getSavedNominatifBatches();
        if (empty($batches)) {
            return;
        }

        $changed = false;
        $updatedBatches = [];
        foreach ($batches as $batch) {
            $batchIds = self::normalizeNominatifIds($batch['report_ids'] ?? []);
            if (in_array($reportId, $batchIds, true)) {
                $changed = true;
                $batch['report_ids'] = array_values(array_filter($batchIds, fn (int $rid) => $rid !== $reportId));
                if (is_array($batch['rows'] ?? null)) {
                    unset($batch['rows'][$reportId], $batch['rows'][(string) $reportId]);
                }
                if (empty($batch['report_ids'])) {
                    continue;
                }
            }
            $updatedBatches[] = $batch;
        }

        if ($changed) {
            self::persistSavedNominatifBatches($updatedBatches);
        }
    }
}

