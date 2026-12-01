<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Schedule extends Model
{
    use HasFactory, SoftDeletes;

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
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'sample_quota' => 'integer',
            'perjadin_quota' => 'integer',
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
     * Dapatkan kuota perjadin dan sisa kuota untuk petugas tertentu.
     */
    public function getOfficerPerjadinInfo(int $userId): array
    {
        $schedOfficer = $this->scheduleOfficers ? $this->scheduleOfficers->firstWhere('user_id', $userId) : null;

        $quota = $schedOfficer ? (int) $schedOfficer->perjadin_quota : (int) ($this->perjadin_quota ?? 1);
        $unit = strtoupper($schedOfficer ? ($schedOfficer->perjadin_unit ?? 'OK') : ($this->perjadin_unit ?? 'OK'));

        $usedCount = OfficerReport::where('user_id', $userId)->where('schedule_id', $this->id)->count();
        $remainingQuota = max(0, $quota - $usedCount);
        $isLocked = ($remainingQuota <= 0);

        return [
            'quota' => $quota,
            'unit' => $unit,
            'used' => $usedCount,
            'remaining' => $remainingQuota,
            'is_locked' => $isLocked,
        ];
    }

    public function officers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'schedule_officers', 'schedule_id', 'user_id')
                    ->withPivot(['id', 'member_type', 'activity_role', 'sample_quota', 'sample_unit', 'perjadin_quota', 'perjadin_unit', 'is_active', 'notes'])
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

