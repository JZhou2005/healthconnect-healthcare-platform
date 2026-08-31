<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthcarePackage;
use App\Models\SystemNotification;
use App\Models\UserPackage;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'activePackages' => HealthcarePackage::where('status', 'active')->count(),
            'activeRegistrations' => UserPackage::where('status', 'active')->count(),
            'notificationsSent' => SystemNotification::count(),
            'recentPackages' => HealthcarePackage::latest('package_id')->take(5)->get(),
        ]);
    }
}
