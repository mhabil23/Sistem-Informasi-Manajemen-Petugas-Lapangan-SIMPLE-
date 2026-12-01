<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentOfficer;
use App\Models\Respondent;
use App\Models\RespondentBast;
use App\Models\RespondentRejection;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FieldProgressController extends Controller
{
    /**
     * Menampilkan Halaman Monitoring Progres Pendataan Lapangan.
     */
    public function index(Request $request)
    {
        $selectedAssignmentId = $request->input('assignment_id');
        $selectedDistrict = $request->input('district');
        $selectedRole = $request->input('officer_role');
        $statusFilter = $request->input('status');
        $search = $request->input('search');

        // 1. Data Dropdown Pilihan
        $assignments = Assignment::orderBy('title')->get();
        $districts = Respondent::DISTRICTS;

        // Ambil penolakan responden yang berstatus pending untuk Notifikasi Alert 30 Detik
        $pendingRejections = RespondentRejection::with(['respondent', 'officer', 'assignment'])
            ->where('status', RespondentRejection::STATUS_PENDING)
            ->latest('rejection_date')
            ->get();

        // 2. Base Query Responden untuk Penghitungan Sampel Lapangan
        $baseRespondentQuery = Respondent::query();
        if ($selectedAssignmentId) {
            $baseRespondentQuery->where('assignment_id', $selectedAssignmentId);
        }
        if ($selectedDistrict) {
            $baseRespondentQuery->where('district', $selectedDistrict);
        }

        // 3. Statistik KPI Ringkasan Lapangan
        $totalFieldSamples = (clone $baseRespondentQuery)->count();
        $completedFieldSamples = (clone $baseRespondentQuery)->where(function ($q) {
            $q->where('progress_status', 'selesai')->orHas('basts');
        })->count();
        $inProgressFieldSamples = (clone $baseRespondentQuery)->where('progress_status', 'sedang_didata')->doesntHave('basts')->count();
        $pendingFieldSamples = max(0, $totalFieldSamples - $completedFieldSamples - $inProgressFieldSamples);
        $totalPercentage = $totalFieldSamples > 0 ? min(100, round(($completedFieldSamples / $totalFieldSamples) * 100, 1)) : 0;

        // 4. Data Petugas Lapangan & Perhitungan Capaian per Petugas
        $officersQuery = User::fieldStaff()
            ->where('status', 'active')
            ->with(['assignedTasks' => function ($q) use ($selectedAssignmentId) {
                if ($selectedAssignmentId) {
                    $q->where('assignments.id', $selectedAssignmentId);
                }
            }])
            ->withCount([
                'respondents' => function ($q) use ($selectedAssignmentId, $selectedDistrict) {
                    if ($selectedAssignmentId) $q->where('assignment_id', $selectedAssignmentId);
                    if ($selectedDistrict) $q->where('district', $selectedDistrict);
                },
                'respondents as completed_count' => function ($q) use ($selectedAssignmentId, $selectedDistrict) {
                    $q->where(function ($sq) {
                        $sq->where('progress_status', 'selesai')->orHas('basts');
                    });
                    if ($selectedAssignmentId) $q->where('assignment_id', $selectedAssignmentId);
                    if ($selectedDistrict) $q->where('district', $selectedDistrict);
                },
                'respondents as in_progress_count' => function ($q) use ($selectedAssignmentId, $selectedDistrict) {
                    $q->where('progress_status', 'sedang_didata')->doesntHave('basts');
                    if ($selectedAssignmentId) $q->where('assignment_id', $selectedAssignmentId);
                    if ($selectedDistrict) $q->where('district', $selectedDistrict);
                },
                'respondents as pending_count' => function ($q) use ($selectedAssignmentId, $selectedDistrict) {
                    $q->where(function ($sq) {
                        $sq->where('progress_status', 'belum_didata')->orWhereNull('progress_status');
                    })->doesntHave('basts');
                    if ($selectedAssignmentId) $q->where('assignment_id', $selectedAssignmentId);
                    if ($selectedDistrict) $q->where('district', $selectedDistrict);
                },
            ]);

        // Filter nama/kontak petugas
        if ($search) {
            $officersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('sobat_id', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $allOfficers = $officersQuery->orderBy('name')->get();

        // 5. Transformasi Data Capaian per Petugas
        $officerProgressList = [];
        $totalOfficersCount = 0;
        $completedOfficersCount = 0;
        $inProgressOfficersCount = 0;
        $notStartedOfficersCount = 0;
        $slowOfficersCount = 0;

        foreach ($allOfficers as $officer) {
            // Filter Peran Petugas (PPL, PML, Pengawas Kabupaten, PCL) dari kegiatan terkait atau profil bawaan
            $matchingTasks = $selectedAssignmentId
                ? $officer->assignedTasks->where('id', (int) $selectedAssignmentId)
                : $officer->assignedTasks;

            $officerRolesList = [];
            foreach ($matchingTasks as $taskAsgn) {
                $rawPivotRoles = $taskAsgn->pivot->activity_roles ?? null;
                $decoded = is_string($rawPivotRoles) ? json_decode($rawPivotRoles, true) : $rawPivotRoles;
                $resolved = AssignmentOfficer::resolveRolesForRow(
                    is_array($decoded) ? $decoded : null,
                    $taskAsgn->pivot->activity_role ?? null,
                    $taskAsgn->pivot->specific_task ?? null,
                    $officer->role,
                    $officer->position
                );
                $officerRolesList = array_merge($officerRolesList, $resolved);
            }

            $officerRolesList = !empty($officerRolesList)
                ? AssignmentOfficer::normalizeRoles($officerRolesList)
                : [$officer->field_role ?? ($officer->role === 'pegawai' ? 'PML' : 'PCL')];

            $officerRole = implode(', ', array_map(
                fn(string $r) => AssignmentOfficer::roleBadgeMeta($r)['short_label'],
                $officerRolesList
            ));

            if ($selectedRole) {
                $canonicalSelected = AssignmentOfficer::canonicalizeRole($selectedRole) ?? strtoupper($selectedRole);
                $matchesSelected = collect($officerRolesList)->contains(
                    fn($r) => strcasecmp($r, $canonicalSelected) === 0 || strcasecmp($r, $selectedRole) === 0
                );
                if (!$matchesSelected) {
                    continue;
                }
            }

            // Hitung Target Responden dari Penugasan Resmi (AssignmentOfficer) atau Jumlah Responden
            $assignedTargetSum = (int) AssignmentOfficer::where('user_id', $officer->id)
                ->when($selectedAssignmentId, fn($q) => $q->where('assignment_id', $selectedAssignmentId))
                ->join('assignments', 'assignments.id', '=', 'assignment_officers.assignment_id')
                ->sum('assignments.target_respondents');

            $target = $assignedTargetSum > 0 ? $assignedTargetSum : max($officer->respondents_count, 0);
            $completed = (int) $officer->completed_count;
            $inProgress = (int) $officer->in_progress_count;
            $pending = max(0, $target - $completed);
            $percentage = $target > 0 ? min(100, round(($completed / $target) * 100, 1)) : ($completed > 0 ? 100 : 0);

            // Tentukan status performa
            if ($percentage >= 100) {
                $statusCategory = 'completed';
                $completedOfficersCount++;
            } elseif ($percentage > 0) {
                $statusCategory = 'in_progress';
                $inProgressOfficersCount++;
                if ($percentage < 50) {
                    $slowOfficersCount++;
                }
            } else {
                $statusCategory = 'not_started';
                $notStartedOfficersCount++;
                $slowOfficersCount++;
            }

            // Filter status jika dipilih di form filter
            if ($statusFilter) {
                if ($statusFilter === 'completed' && $statusCategory !== 'completed') continue;
                if ($statusFilter === 'in_progress' && $statusCategory !== 'in_progress') continue;
                if ($statusFilter === 'not_started' && $statusCategory !== 'not_started') continue;
                if ($statusFilter === 'slow' && $percentage >= 50) continue;
            }

            // Wilayah kecamatan dominan petugas
            $officerDistricts = Respondent::where('officer_id', $officer->id)
                ->when($selectedAssignmentId, fn($q) => $q->where('assignment_id', $selectedAssignmentId))
                ->whereNotNull('district')
                ->distinct()
                ->pluck('district')
                ->take(3)
                ->toArray();

            // Link WhatsApp pengingat
            $cleanPhone = preg_replace('/[^0-9]/', '', (string)$officer->phone);
            if (str_starts_with($cleanPhone, '0')) {
                $cleanPhone = '62' . substr($cleanPhone, 1);
            }
            $waMessage = rawurlencode("Halo Rekan {$officer->name},\n\nMengingatkan terkait progres pendataan lapangan SIMPEL BPS Kolaka Utara:\n• Target Responden: {$target}\n• Realisasi BAST: {$completed} ({$percentage}%)\n• Sisa Belum Selesai: {$pending}\n\nMohon untuk mempercepat kunjungan responden dan penerbitan formulir tanda terima BAST resmi. Terima kasih.");
            $waUrl = !empty($cleanPhone) ? "https://wa.me/{$cleanPhone}?text={$waMessage}" : null;

            $officerProgressList[] = [
                'officer' => $officer,
                'role' => $officerRole,
                'roles_list' => $officerRolesList,
                'target' => $target,
                'completed' => $completed,
                'in_progress' => $inProgress,
                'pending' => $pending,
                'percentage' => $percentage,
                'status_category' => $statusCategory,
                'districts' => $officerDistricts,
                'wa_url' => $waUrl,
                'phone' => $officer->phone,
                'pending_rejections_count' => $pendingRejections->where('officer_id', $officer->id)->count(),
            ];

            $totalOfficersCount++;
        }

        // Urutkan petugas berdasarkan persentase capaian tertinggi (atau bisa diubah sesuai kebutuhan)
        usort($officerProgressList, fn($a, $b) => $b['percentage'] <=> $a['percentage']);

        // 6. Rekapitulasi Progres per 15 Kecamatan
        $districtSummaries = [];
        foreach ($districts as $districtName) {
            $dQuery = Respondent::where('district', $districtName);
            if ($selectedAssignmentId) {
                $dQuery->where('assignment_id', $selectedAssignmentId);
            }

            $dTotal = (clone $dQuery)->count();
            $dCompleted = (clone $dQuery)->where(function ($q) {
                $q->where('progress_status', 'selesai')->orHas('basts');
            })->count();
            $dPending = max(0, $dTotal - $dCompleted);
            $dPercent = $dTotal > 0 ? min(100, round(($dCompleted / $dTotal) * 100, 1)) : 0;

            // Jumlah petugas di kecamatan ini
            $dOfficersCount = (clone $dQuery)->whereNotNull('officer_id')->distinct('officer_id')->count('officer_id');

            $districtSummaries[] = [
                'name' => $districtName,
                'total' => $dTotal,
                'completed' => $dCompleted,
                'pending' => $dPending,
                'percentage' => $dPercent,
                'officers_count' => $dOfficersCount,
            ];
        }

        // Urutkan kecamatan berdasarkan persentase tertinggi
        usort($districtSummaries, fn($a, $b) => $b['percentage'] <=> $a['percentage']);

        // 7. Rekapitulasi Progres per Tim Lapangan (PML & PCL/PPL)
        $pmlOfficers = User::where('role', 'pegawai')
            ->orWhereHas('assignmentOfficers', function ($q) {
                $q->where('activity_role', 'like', '%PML%')
                  ->orWhereJsonContains('activity_roles', AssignmentOfficer::ROLE_PML)
                  ->orWhereJsonContains('activity_roles', AssignmentOfficer::ROLE_PENGAWAS_KABUPATEN);
            })
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $teamProgressList = [];
        foreach ($pmlOfficers as $pml) {
            $pmlAssignmentIds = AssignmentOfficer::where('user_id', $pml->id)
                ->when($selectedAssignmentId, fn($q) => $q->where('assignment_id', $selectedAssignmentId))
                ->pluck('assignment_id')
                ->toArray();

            $memberQuery = User::where('id', '!=', $pml->id)
                ->whereIn('role', ['petugas', 'pegawai']);

            if (!empty($pmlAssignmentIds)) {
                $memberQuery->whereHas('assignmentOfficers', fn($q) => $q->whereIn('assignment_id', $pmlAssignmentIds));
            }
            if (!empty($pml->district) && $pml->district !== 'match') {
                $memberQuery->where('district', $pml->district);
            }
            if ($selectedDistrict) {
                $memberQuery->where('district', $selectedDistrict);
            }

            $memberOfficers = $memberQuery->get(['id', 'name', 'phone', 'role', 'district']);
            $teamOfficerIds = array_merge([$pml->id], $memberOfficers->pluck('id')->toArray());

            $tQuery = Respondent::whereIn('officer_id', $teamOfficerIds);
            if ($selectedAssignmentId) {
                $tQuery->where('assignment_id', $selectedAssignmentId);
            }
            if ($selectedDistrict) {
                $tQuery->where('district', $selectedDistrict);
            }

            $tTarget = (clone $tQuery)->count();
            $tCompleted = (clone $tQuery)->where(function ($q) {
                $q->where('progress_status', 'selesai')->orHas('basts');
            })->count();
            $tInProgress = (clone $tQuery)->where('progress_status', 'sedang_didata')->count();
            $tPending = max(0, $tTarget - $tCompleted);
            $tPercentage = $tTarget > 0 ? min(100, round(($tCompleted / $tTarget) * 100, 1)) : ($tCompleted > 0 ? 100 : 0);

            if ($tTarget > 0 || count($pmlAssignmentIds) > 0 || $memberOfficers->count() > 0) {
                $teamProgressList[] = [
                    'pml' => $pml,
                    'members' => $memberOfficers,
                    'target' => $tTarget,
                    'completed' => $tCompleted,
                    'in_progress' => $tInProgress,
                    'pending' => $tPending,
                    'percentage' => $tPercentage,
                    'district' => $pml->district ?: '-',
                ];
            }
        }
        usort($teamProgressList, fn($a, $b) => $b['percentage'] <=> $a['percentage']);

        return view('admin.progress.field', compact(
            'assignments',
            'districts',
            'selectedAssignmentId',
            'selectedDistrict',
            'selectedRole',
            'statusFilter',
            'search',
            'totalFieldSamples',
            'completedFieldSamples',
            'inProgressFieldSamples',
            'pendingFieldSamples',
            'totalPercentage',
            'officerProgressList',
            'teamProgressList',
            'districtSummaries',
            'totalOfficersCount',
            'completedOfficersCount',
            'inProgressOfficersCount',
            'notStartedOfficersCount',
            'slowOfficersCount',
            'pendingRejections'
        ));
    }

    /**
     * Export data progres pendataan lapangan ke file CSV / Excel.
     */
    public function exportExcel(Request $request)
    {
        $selectedAssignmentId = $request->input('assignment_id');
        $selectedDistrict = $request->input('district');

        $assignmentTitle = 'Semua_Kegiatan';
        if ($selectedAssignmentId) {
            $asgn = Assignment::find($selectedAssignmentId);
            if ($asgn) {
                $assignmentTitle = preg_replace('/[^A-Za-z0-9_\-]/', '_', $asgn->title);
            }
        }

        $filename = "Progres_Pendataan_Lapangan_{$assignmentTitle}_" . date('Ymd_His') . ".csv";

        $officers = User::fieldStaff()
            ->where('status', 'active')
            ->withCount([
                'respondents' => function ($q) use ($selectedAssignmentId, $selectedDistrict) {
                    if ($selectedAssignmentId) $q->where('assignment_id', $selectedAssignmentId);
                    if ($selectedDistrict) $q->where('district', $selectedDistrict);
                },
                'respondents as completed_count' => function ($q) use ($selectedAssignmentId, $selectedDistrict) {
                    $q->where(function ($sq) {
                        $sq->where('progress_status', 'selesai')->orHas('basts');
                    });
                    if ($selectedAssignmentId) $q->where('assignment_id', $selectedAssignmentId);
                    if ($selectedDistrict) $q->where('district', $selectedDistrict);
                },
            ])
            ->orderBy('name')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($officers, $selectedAssignmentId) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8

            fputcsv($handle, [
                'NO',
                'NAMA PETUGAS',
                'PERAN (PCL/PML)',
                'NOMOR HP / WA',
                'TARGET RESPONDEN',
                'REALISASI BAST SELESAI',
                'SISA BELUM SELESAI',
                'PERSENTASE CAPAIAN (%)',
                'STATUS KINERJA',
            ]);

            $no = 1;
            foreach ($officers as $off) {
                $role = $off->field_role ?? ($off->role === 'pegawai' ? 'PML' : 'PCL');
                $target = max($off->respondents_count, 0);
                $completed = (int) $off->completed_count;
                $pending = max(0, $target - $completed);
                $percent = $target > 0 ? min(100, round(($completed / $target) * 100, 1)) : 0;
                $status = $percent >= 100 ? 'Selesai 100%' : ($percent > 0 ? 'Sedang Berjalan' : 'Belum Mulai');

                fputcsv($handle, [
                    $no++,
                    $off->name,
                    $role,
                    $off->phone ?? '-',
                    $target,
                    $completed,
                    $pending,
                    $percent . '%',
                    $status,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Mengambil daftar responden per petugas lapangan untuk Modal Detail Progres & Verifikasi Penolakan.
     */
    public function officerRespondents(Request $request, User $officer)
    {
        try {
            $selectedAssignmentId = $request->input('assignment_id');
            $selectedDistrict = $request->input('district');

            $query = Respondent::with([
                'assignment:id,title',
                'latestRejection.approver:id,name',
                'latestRejection.replacementRespondent:id,name',
                'basts:id,respondent_id,bast_number,bast_date',
            ])->where('officer_id', $officer->id);

            if ($selectedAssignmentId) {
                $query->where('assignment_id', $selectedAssignmentId);
            }
            if ($selectedDistrict) {
                $query->where('district', $selectedDistrict);
            }

            $respondents = $query->orderBy('is_active', 'desc')
                ->orderByRaw("CASE WHEN progress_status = 'selesai' THEN 1 WHEN progress_status = 'sedang_didata' THEN 2 ELSE 3 END")
                ->orderBy('name')
                ->get();

            $items = $respondents->map(function ($r) {
                $latestRej = $r->latestRejection;
                $rejectionData = null;
                if ($latestRej) {
                    $rejectionData = [
                        'id' => $latestRej->id,
                        'rejection_number' => $latestRej->rejection_number,
                        'reason' => $latestRej->reason,
                        'notes' => $latestRej->notes,
                        'status' => $latestRej->status,
                        'rejection_date' => $latestRej->rejection_date ? $latestRej->rejection_date->format('d/m/Y') : '-',
                        'witness_name' => $latestRej->witness_name,
                        'witness_position' => $latestRej->witness_position,
                        'has_signature' => !empty($latestRej->signature_path),
                        'admin_notes' => $latestRej->admin_notes,
                        'approved_at' => $latestRej->approved_at ? $latestRej->approved_at->format('d/m/Y H:i') : null,
                        'approver_name' => $latestRej->approver?->name,
                        'replacement_respondent_id' => $latestRej->replacement_respondent_id,
                        'replacement_name' => $latestRej->replacementRespondent?->name,
                        'preview_url' => route('admin.respondents.rejections.preview', $latestRej->id),
                        'download_url' => route('admin.respondents.rejections.download', $latestRej->id),
                        'approve_url' => route('admin.respondents.rejections.approve', $latestRej->id),
                        'reject_url' => route('admin.respondents.rejections.reject', $latestRej->id),
                        'replacement_url' => route('admin.respondents.rejections.replacement', $latestRej->id),
                    ];
                }

                $inputDateFormatted = $r->input_date
                    ? $r->input_date->format('d/m/Y')
                    : ($r->created_at ? $r->created_at->format('d/m/Y') : '-');

                $hasBast = $r->basts && $r->basts->isNotEmpty();
                $isCompleted = ($r->progress_status === 'selesai' || $hasBast);
                $isMenolakPending = ($latestRej && $latestRej->status === RespondentRejection::STATUS_PENDING);
                $isMenolakApproved = (!$r->is_active && $latestRej && $latestRej->status === RespondentRejection::STATUS_APPROVED);

                $statusKey = 'belum_didata';
                $statusLabel = 'Belum Didata';
                $statusBadge = '<span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1" style="font-size: 0.72rem;"><i class="bi bi-clock me-1"></i>Belum Didata</span>';

                if ($isMenolakPending) {
                    $statusKey = 'menolak_pending';
                    $statusLabel = 'Menolak (Perlu ACC)';
                    $statusBadge = '<span class="badge bg-danger text-white rounded-pill px-2.5 py-1" style="font-size: 0.72rem;"><i class="bi bi-exclamation-octagon-fill me-1"></i>Menolak (Pending ACC)</span>';
                } elseif ($isMenolakApproved) {
                    $statusKey = 'menolak_approved';
                    $statusLabel = 'Nonaktif (Menolak)';
                    $statusBadge = '<span class="badge bg-secondary text-white rounded-pill px-2.5 py-1" style="font-size: 0.72rem;"><i class="bi bi-slash-circle me-1"></i>Nonaktif (Menolak)</span>';
                } elseif (!$r->is_active) {
                    $statusKey = 'nonaktif';
                    $statusLabel = 'Nonaktif' . ($r->inactive_reason ? " ({$r->inactive_reason})" : '');
                    $statusBadge = '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1" style="font-size: 0.72rem;"><i class="bi bi-x-circle me-1"></i>Nonaktif</span>';
                } elseif ($isCompleted) {
                    $statusKey = 'selesai';
                    $statusLabel = 'Selesai Didata';
                    $statusBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1" style="font-size: 0.72rem;"><i class="bi bi-check2-circle me-1"></i>Selesai</span>';
                } elseif ($r->progress_status === 'sedang_didata') {
                    $statusKey = 'sedang_didata';
                    $statusLabel = 'Sedang Didata';
                    $statusBadge = '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5 py-1" style="font-size: 0.72rem;"><i class="bi bi-hourglass-split me-1"></i>Sedang Didata</span>';
                }

                return [
                    'id' => $r->id,
                    'name' => $r->name,
                    'family_head_name' => $r->family_head_name ?: $r->name,
                    'informant_name' => $r->informant_name ?: $r->name,
                    'respondent_status' => $r->respondent_status ?: 'Kepala Keluarga (KRT)',
                    'address' => $r->address,
                    'district' => $r->district,
                    'phone' => $r->phone,
                    'agency' => $r->agency,
                    'assignment_title' => $r->assignment?->title ?? '-',
                    'assignment_id' => $r->assignment_id,
                    'input_date' => $inputDateFormatted,
                    'raw_input_date' => $r->input_date ? $r->input_date->format('Y-m-d') : null,
                    'is_active' => (bool)$r->is_active,
                    'inactive_reason' => $r->inactive_reason,
                    'status_key' => $statusKey,
                    'status_label' => $statusLabel,
                    'status_badge' => $statusBadge,
                    'has_bast' => $hasBast,
                    'bast_number' => $hasBast ? $r->basts->first()->bast_number : null,
                    'rejection' => $rejectionData,
                ];
            });

            return response()->json([
                'success' => true,
                'officer' => [
                    'id' => $officer->id,
                    'name' => $officer->name,
                    'phone' => $officer->phone,
                    'role' => $officer->field_role ?? ($officer->role === 'pegawai' ? 'PML' : 'PCL'),
                ],
                'total' => $items->count(),
                'counts' => [
                    'total' => $items->count(),
                    'completed' => $items->where('status_key', 'selesai')->count(),
                    'in_progress' => $items->where('status_key', 'sedang_didata')->count(),
                    'pending' => $items->where('status_key', 'belum_didata')->count(),
                    'rejected_pending' => $items->where('status_key', 'menolak_pending')->count(),
                    'rejected_approved' => $items->where('status_key', 'menolak_approved')->count(),
                ],
                'respondents' => $items->values(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data responden petugas: ' . $e->getMessage(),
            ], 500);
        }
    }
}
