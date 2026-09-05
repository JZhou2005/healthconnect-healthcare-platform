<?php

namespace App\Http\Controllers;

use App\Models\HealthcarePackage;
use App\Models\UserPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HealthcarePackageController extends Controller
{
    public function index(Request $request): View
    {
        $packages = HealthcarePackage::query()
            ->whereIn('status', ['active', 'cancelled', 'inactive'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('price')
            ->get();

        // Retrieve active user packages for current patient
        $registrations = UserPackage::query()
            ->where('patient_id', $request->user()->id)
            ->where('status', 'active')
            ->get();

        return view('patient.packages.index', compact('packages', 'registrations'));
    }

    public function show(HealthcarePackage $healthcarePackage): View
    {
        abort_unless(in_array($healthcarePackage->status, ['active', 'cancelled', 'inactive'], true), 404);

        return view('patient.packages.show', compact('healthcarePackage'));
    }

    public function register(Request $request, HealthcarePackage $healthcarePackage): RedirectResponse
    {
        if ($healthcarePackage->status !== 'active') {
            return back()->with('error', 'This package is no longer available.');
        }

        $userId = $request->user()->id;
        $packageId = $healthcarePackage->getKey();

        $alreadyRegistered = UserPackage::query()
            ->where('patient_id', $userId)
            ->where('package_id', $packageId)
            ->where('status', 'active')
            ->exists();

        if ($alreadyRegistered) {
            return back()->with('info', 'You are already registered for this package.');
        }

        DB::transaction(function () use ($healthcarePackage, $userId, $packageId) {
            $startDate = now()->startOfDay();
            $duration = $healthcarePackage->duration ?? $healthcarePackage->duration_days ?? 30;

            UserPackage::create([
                'patient_id' => $userId,
                'package_id' => $packageId,
                'start_date' => $startDate,
                'end_date'   => $startDate->copy()->addDays((int) $duration),
                'status'     => 'active',
            ]);
        });

        return redirect()
            ->route('patient.packages.index')
            ->with('success', 'Package registration completed successfully.');
    }
}