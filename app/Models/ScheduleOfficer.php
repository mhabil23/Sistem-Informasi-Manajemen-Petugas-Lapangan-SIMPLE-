<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleOfficer extends Model
{
    use HasFactory;

    protected $table = 'schedule_officers';

    protected $fillable = [
        'schedule_id',
        'user_id',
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
        'st_number',
        'st_date',
        'st_subject',
        'st_document_link',
        'sk_number',
        'sk_date',
        'sk_subject',
        'sk_document_link',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'execution_date' => 'date',
            'sample_quota' => 'integer',
            'perjadin_quota' => 'integer',
            'transport_cost' => 'integer',
            'daily_allowance' => 'integer',
            'st_date' => 'date',
            'sk_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'schedule_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function isZeroQuota(): bool
    {
        return ($this->sample_quota ?? 0) === 0 && ($this->perjadin_quota ?? 0) === 0;
    }

    public function isOrganik(): bool
    {
        return strtolower($this->member_type ?? 'mitra') === 'organik';
    }

    public function getMemberTypeLabelAttribute(): string
    {
        return $this->isOrganik() ? 'Organik' : 'Mitra';
    }

    public function getPerjadinUnitLabelAttribute(): string
    {
        $unit = strtoupper($this->perjadin_unit ?? 'OK');
        if ($unit === 'OP') {
            return 'OP (>8 Jam dalam kota)';
        }
        return 'OK (≤8 Jam dalam kota)';
    }

    public function resolveMatchingAssignmentOfficer(?Schedule $schedule = null, ?AssignmentOfficer $assignmentOfficer = null): ?AssignmentOfficer
    {
        $targetSchedule = $schedule ?? $this->schedule;
        if (!$targetSchedule?->assignment_id) {
            return $assignmentOfficer;
        }

        $normalizeCode = static fn (?string $value): string => preg_replace('/\s+/', '', mb_strtolower(trim((string) $value))) ?? '';

        $officerUser = $this->relationLoaded('user')
            ? $this->user
            : ($this->user_id ? User::withTrashed()->find($this->user_id) : null);

        $officerNik = $normalizeCode($officerUser?->nik ?? ($officerUser?->getAttribute('nip') ?? null));
        $officerSobat = $normalizeCode($officerUser?->sobat_id ?? null);

        if ($assignmentOfficer !== null) {
            $aoUser = $assignmentOfficer->relationLoaded('user')
                ? $assignmentOfficer->user
                : ($assignmentOfficer->user_id ? User::withTrashed()->find($assignmentOfficer->user_id) : null);
            $aoNik = $normalizeCode($aoUser?->nik ?? ($aoUser?->getAttribute('nip') ?? null));
            $aoSobat = $normalizeCode($aoUser?->sobat_id ?? null);

            if ($officerNik !== '' && $aoNik === $officerNik) {
                return $assignmentOfficer;
            }
            if ($officerNik === '' && $officerSobat !== '' && $aoSobat === $officerSobat) {
                return $assignmentOfficer;
            }
            if ($officerNik === '' && $officerSobat === '' && $this->user_id && (int) $assignmentOfficer->user_id === (int) $this->user_id) {
                return $assignmentOfficer;
            }
        }

        if ($targetSchedule->relationLoaded('assignment')
            && $targetSchedule->assignment
            && $targetSchedule->assignment->relationLoaded('assignmentOfficers')
        ) {
            $assignmentOfficers = $targetSchedule->assignment->assignmentOfficers;
        } else {
            $assignmentOfficers = AssignmentOfficer::with('user')
                ->where('assignment_id', $targetSchedule->assignment_id)
                ->get();
        }

        if ($assignmentOfficers->isEmpty()) {
            return null;
        }

        $rankMatch = fn (AssignmentOfficer $ao): int => ((int) $ao->user_id === (int) $this->user_id ? 10 : 0)
            + ($ao->is_active ? 1 : 0);

        $resolveAoUser = function (AssignmentOfficer $ao): ?User {
            if ($ao->relationLoaded('user')) {
                return $ao->user;
            }
            return $ao->user_id ? User::withTrashed()->find($ao->user_id) : null;
        };

        // Prioritas 1: Cocokkan berdasarkan NIK / NIP (mencegah tertukar jika ada nama petugas yang sama)
        if ($officerNik !== '') {
            $byNik = $assignmentOfficers
                ->filter(function (AssignmentOfficer $ao) use ($officerNik, $normalizeCode, $resolveAoUser) {
                    $aoUser = $resolveAoUser($ao);
                    $aoNik = $normalizeCode($aoUser?->nik ?? ($aoUser?->getAttribute('nip') ?? null));
                    return $aoNik !== '' && $aoNik === $officerNik;
                })
                ->sortByDesc($rankMatch)
                ->first();

            if ($byNik) {
                return $byNik;
            }
        }

        // Prioritas 2: Cocokkan berdasarkan ID SOBAT
        if ($officerSobat !== '') {
            $bySobat = $assignmentOfficers
                ->filter(function (AssignmentOfficer $ao) use ($officerSobat, $normalizeCode, $resolveAoUser) {
                    $aoUser = $resolveAoUser($ao);
                    $aoSobat = $normalizeCode($aoUser?->sobat_id ?? null);
                    return $aoSobat !== '' && $aoSobat === $officerSobat;
                })
                ->sortByDesc($rankMatch)
                ->first();

            if ($bySobat) {
                return $bySobat;
            }
        }

        // Prioritas 3: Fallback ke user_id persis (untuk mitra tanpa NIK/NIP/ID SOBAT); tidak pernah mencocokkan lewat nama
        if ($this->user_id) {
            return $assignmentOfficers
                ->where('user_id', (int) $this->user_id)
                ->sortByDesc(fn (AssignmentOfficer $ao) => $ao->is_active ? 1 : 0)
                ->first();
        }

        return null;
    }

    public function resolvedDestinationLocation(?Schedule $schedule = null, ?AssignmentOfficer $assignmentOfficer = null): ?string
    {
        $custom = trim((string) ($this->destination_location ?? ''));
        if ($custom !== '') {
            return $custom;
        }

        $targetSchedule = $schedule ?? $this->schedule;
        $rawSchedDest = trim((string) ($targetSchedule?->destination_location ?? ''));
        if (
            $targetSchedule?->isDynamicOriginLocation()
            && !Schedule::isPlaceholderDestination($rawSchedDest)
            && stripos($rawSchedDest, 'kantor bps') !== false
        ) {
            return $rawSchedDest;
        }

        $targetAssignmentOfficer = $this->resolveMatchingAssignmentOfficer($targetSchedule, $assignmentOfficer);
        $asgnDest = trim((string) ($targetAssignmentOfficer?->resolved_destination_location ?? ''));
        if ($asgnDest !== '') {
            return $asgnDest;
        }

        $schedSummary = $targetSchedule?->resolvedDestinationSummary();
        return $schedSummary !== null && trim($schedSummary) !== '' ? trim($schedSummary) : null;
    }

    public function resolvedTransportCost(?Schedule $schedule = null): ?int
    {
        $targetSchedule = $schedule ?? $this->schedule;
        $unit = strtoupper((string) ($this->perjadin_unit ?? $targetSchedule?->perjadin_unit ?? ''));
        if (!in_array($unit, [Schedule::UNIT_OK, Schedule::UNIT_OP], true)) {
            return null;
        }

        if ($this->transport_cost !== null) {
            return (int) $this->transport_cost;
        }

        return $targetSchedule?->transport_cost ?? Schedule::DEFAULT_TRANSPORT_COST;
    }

    public function resolvedDailyAllowance(?Schedule $schedule = null): ?int
    {
        $targetSchedule = $schedule ?? $this->schedule;
        $unit = strtoupper((string) ($this->perjadin_unit ?? $targetSchedule?->perjadin_unit ?? ''));
        if ($unit !== Schedule::UNIT_OP) {
            return null;
        }

        if ($this->daily_allowance !== null) {
            return (int) $this->daily_allowance;
        }

        return $targetSchedule?->daily_allowance ?? Schedule::DEFAULT_DAILY_ALLOWANCE;
    }

    public function submittedPerjadinCount(): int
    {
        if (!$this->schedule_id || !$this->user_id) {
            return 0;
        }

        return OfficerReport::where('schedule_id', $this->schedule_id)
            ->where('user_id', $this->user_id)
            ->count();
    }

    public function totalUserQuotaOnSchedule(): int
    {
        if (!$this->schedule_id || !$this->user_id) {
            return max(0, (int) ($this->perjadin_quota ?? 0));
        }

        if ($this->relationLoaded('schedule') && $this->schedule && $this->schedule->relationLoaded('scheduleOfficers')) {
            return (int) $this->schedule->scheduleOfficers
                ->where('user_id', $this->user_id)
                ->where('is_active', true)
                ->sum(fn (self $row) => max(0, (int) ($row->perjadin_quota ?? 0)));
        }

        return (int) self::where('schedule_id', $this->schedule_id)
            ->where('user_id', $this->user_id)
            ->where('is_active', true)
            ->sum('perjadin_quota');
    }

    public function remainingPerjadinQuota(): int
    {
        if (!$this->is_active) {
            return 0;
        }

        return max(0, $this->totalUserQuotaOnSchedule() - $this->submittedPerjadinCount());
    }

    public function canSubmitPerjadin(): bool
    {
        return $this->remainingPerjadinQuota() > 0;
    }

    public function hasSkBasis(): bool
    {
        return filled($this->sk_number) || $this->sk_date !== null || filled($this->sk_subject) || filled($this->sk_document_link);
    }

    public function formattedSkBasisText(): ?string
    {
        if (!$this->hasSkBasis()) {
            return null;
        }

        $parts = [];
        if (filled($this->sk_number)) {
            $parts[] = 'Nomor Surat Tugas ' . trim((string) $this->sk_number);
        }
        if ($this->sk_date) {
            $parts[] = 'Tanggal ' . $this->sk_date->translatedFormat('d F Y');
        }
        if (filled($this->sk_subject)) {
            $parts[] = 'Perihal ' . trim((string) $this->sk_subject);
        }

        return implode(' ', $parts) ?: null;
    }

    public function getSampleFormattedAttribute(): string
    {
        if ($this->isZeroQuota()) {
            return '0 (Batal Turun)';
        }
        return ($this->sample_quota ?? 0) . ' ' . ($this->sample_unit ?? 'Rumah Tangga');
    }

    public function getPerjadinFormattedAttribute(): string
    {
        if ($this->isZeroQuota()) {
            return '0 (Batal Turun)';
        }
        return ($this->perjadin_quota ?? 1) . ' ' . strtoupper($this->perjadin_unit ?? 'OK');
    }
}
