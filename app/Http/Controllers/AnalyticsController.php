<?php

namespace App\Http\Controllers;

use App\Models\Queue;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    /**
     * Display clinic operational analytics and metrics.
     */
    public function index()
    {
        $today = now()->today();

        // Fetch today's tickets
        $todayQueues = Queue::whereDate('created_at', $today)->get();

        // Key Counts
        $totalTickets = $todayQueues->count();
        $totalServed = $todayQueues->where('status', 'completed')->count();
        $totalWaiting = $todayQueues->where('status', 'waiting')->count();
        $totalSkipped = $todayQueues->where('status', 'skipped')->count();
        $totalInConsultation = $todayQueues->where('status', 'in_consultation')->count();

        // Calculate Average Wait Time (created_at -> called_at)
        $calledQueues = $todayQueues->whereNotNull('called_at');
        $avgWaitMinutes = 0;
        if ($calledQueues->count() > 0) {
            $totalWaitSecs = $calledQueues->reduce(function ($carry, $item) {
                return $carry + $item->created_at->diffInSeconds($item->called_at);
            }, 0);
            $avgWaitMinutes = round(($totalWaitSecs / $calledQueues->count()) / 60, 1);
        }

        // Calculate Average Consultation Time (called_at -> completed_at)
        $completedQueues = $todayQueues->where('status', 'completed')->whereNotNull('completed_at');
        $avgConsultMinutes = 0;
        if ($completedQueues->count() > 0) {
            $totalConsultSecs = $completedQueues->reduce(function ($carry, $item) {
                return $carry + Carbon::parse($item->called_at)->diffInSeconds($item->completed_at);
            }, 0);
            $avgConsultMinutes = round(($totalConsultSecs / $completedQueues->count()) / 60, 1);
        }

        // Doctor Performance Breakdown
        $doctors = User::where('role', 'doctor')->get();
        $doctorStats = $doctors->map(function ($doc) use ($todayQueues) {
            $docQueues = $todayQueues->where('doctor_id', $doc->id);
            $completed = $docQueues->where('status', 'completed')->count();
            $skipped = $docQueues->where('status', 'skipped')->count();
            $inConsultation = $docQueues->where('status', 'in_consultation')->count();
            $waiting = $docQueues->where('status', 'waiting')->count();

            return [
                'id' => $doc->id,
                'name' => $doc->name,
                'email' => $doc->email,
                'total' => $docQueues->count(),
                'completed' => $completed,
                'skipped' => $skipped,
                'inConsultation' => $inConsultation,
                'waiting' => $waiting,
            ];
        });

        return view('analytics.index', compact(
            'totalTickets',
            'totalServed',
            'totalWaiting',
            'totalSkipped',
            'totalInConsultation',
            'avgWaitMinutes',
            'avgConsultMinutes',
            'doctorStats'
        ));
    }
}