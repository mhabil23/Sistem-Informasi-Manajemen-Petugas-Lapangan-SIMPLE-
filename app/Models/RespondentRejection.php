<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class RespondentRejection extends Model
{
    use HasFactory;

    protected $table = 'respondent_rejections';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const REASONS = [
        'Menolak Memberikan Keterangan' => 'Menolak Memberikan Keterangan / Informasi Apapun',
        'Menolak Dikunjungi' => 'Menolak Menerima Kunjungan Petugas Lapangan',
        'Tidak Bersedia Menandatangani Kuesioner' => 'Tidak Bersedia Mengisi / Menandatangani Dokumen Sensus',
        'Pindah Domisili Tanpa Info' => 'Responden Pindah Domisili Keluar Wilayah Tugas',
        'Lainnya' => 'Alasan Khusus Lainnya',
    ];

    protected $fillable = [
        'rejection_number',
        'respondent_id',
        'assignment_id',
        'officer_id',
        'rejection_date',
        'reason',
        'notes',
        'signer_type',
        'witness_name',
        'witness_position',
        'signature_path',
        'officer_signature_path',
        'status',
        'approved_by',
        'approved_at',
        'admin_notes',
        'replacement_respondent_id',
    ];

    protected function casts(): array
    {
        return [
            'rejection_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(Respondent::class, 'respondent_id')->withTrashed();
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function replacementRespondent(): BelongsTo
    {
        return $this->belongsTo(Respondent::class, 'replacement_respondent_id');
    }

    public static function generateRejectionNumber(): string
    {
        $year = now()->year;
        $monthRoman = match (now()->month) {
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        };

        $last = DB::table('respondent_rejections')
            ->whereYear('created_at', $year)
            ->orderBy('id', 'desc')
            ->first();

        $seq = $last ? (((int) substr($last->rejection_number, -4)) + 1) : 1;
        $seqFormatted = str_pad($seq, 4, '0', STR_PAD_LEFT);

        return "SPM-{$year}/{$monthRoman}/{$seqFormatted}";
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 text-nowrap fw-semibold" style="font-size: 0.68rem;"><i class="bi bi-check-circle-fill me-1"></i>Disetujui Admin (Nonaktif)</span>',
            self::STATUS_REJECTED => '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 text-nowrap fw-semibold" style="font-size: 0.68rem;"><i class="bi bi-x-circle-fill me-1"></i>Ditolak Admin (Kunjungan Ulang)</span>',
            default => '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5 py-1 text-nowrap fw-semibold" style="font-size: 0.68rem;"><i class="bi bi-hourglass-split me-1"></i>Menunggu Verifikasi Admin</span>',
        };
    }
}
