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
        'sample_quota',
        'sample_unit',
        'perjadin_quota',
        'perjadin_unit',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'sample_quota' => 'integer',
            'perjadin_quota' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'schedule_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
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
