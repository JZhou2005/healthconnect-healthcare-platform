<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthcarePackage;
use App\Models\Queue;
use App\Models\SystemNotification;
use App\Models\UserPackage;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        // Member 1's Queue Query (Supports both 'waiting' and 'Waiting', without strict date locking)
        $waitingTickets = Queue::with(['patient', 'doctor'])
            ->whereIn('status', ['waiting', 'Waiting'])
            ->orderBy('doctor_id')
            ->orderByRaw('CASE WHEN sequence_number IS NULL THEN id ELSE sequence_number END ASC')
            ->get()
            ->groupBy('doctor_id');

        return view('admin.dashboard', [
            'activePackages'       => HealthcarePackage::where('status', 'active')->count(),
            'activeRegistrations'  => UserPackage::where('status', 'active')->count(),
            'notificationsSent'    => SystemNotification::count(),
            'recentPackages'       => HealthcarePackage::latest('package_id')->take(5)->get(),
            'waitingTickets'       => $waitingTickets,
        ]);
    }
}