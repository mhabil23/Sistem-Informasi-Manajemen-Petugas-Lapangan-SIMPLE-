<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ScheduleController extends Controller
{
    public function index()
    {
        $userId = Auth::id();

        $baseQuery = Schedule::where(function ($q) use ($userId) {
            $q->where('officer_id', $userId)
              ->orWhereNull('officer_id')
              ->orWhereHas('scheduleOfficers', function ($sq) use ($userId) {
                  $sq->where('user_id', $userId);
              });
        });

        $schedules = (clone $baseQuery)
            ->with(['assignment.assignmentOfficers', 'scheduleOfficers', 'reports'])
            ->orderBy('start_time', 'asc')
            ->paginate(10);

        $totalSchedules = (clone $baseQuery)->count();

        $upcomingSchedules = (clone $baseQuery)
            ->where('start_time', '>=', now())
            ->count();

        return view('petugas.schedules.index', compact(
            'schedules',
            'totalSchedules',
            'upcomingSchedules'
        ));
    }
}

