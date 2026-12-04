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

    public function resolvedDestinationLocation(?Schedule $schedule = null, ?AssignmentOfficer $assignmentOfficer = null): ?string
    {
        $custom = trim((string) ($this->destination_location ?? ''));
        if ($custom !== '') {
            return $custom;
        }

        $targetSchedule = $schedule ?? $this->schedule;
        if (!$targetSchedule?->isDynamicOriginLocation()) {
            $targetAssignmentOfficer = $assignmentOfficer;
            if (!$targetAssignmentOfficer && $this->user_id && $targetSchedule?->assignment_id) {
                if ($targetSchedule->relationLoaded('assignment')
                    && $targetSchedule->assignment
                    && $targetSchedule->assignment->relationLoaded('assignmentOfficers')
                ) {
                    $targetAssignmentOfficer = $targetSchedule->assignment->assignmentOfficers->firstWhere('user_id', $this->user_id);
                } else {
                    $targetAssignmentOfficer = AssignmentOfficer::where('assignment_id', $targetSchedule->assignment_id)
                        ->where('user_id', $this->user_id)
                        ->first();
                }
            }

            $asgnDest = trim((string) ($targetAssignmentOfficer?->resolved_destination_location ?? ''));
            if ($asgnDest !== '') {
                return $asgnDest;
            }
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
