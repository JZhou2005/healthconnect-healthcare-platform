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

        $registrations = UserPackage::query()
            ->where('patient_id', $request->user()->id)
            ->where('status', 'active')
            ->get()
            ->keyBy('package_id');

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

        $alreadyRegistered = UserPackage::query()
            ->where('patient_id', $request->user()->id)
            ->where('package_id', $healthcarePackage->package_id)
            ->where('status', 'active')
            ->exists();

        if ($alreadyRegistered) {
            return back()->with('info', 'You are already registered for this package.');
        }

        DB::transaction(function () use ($request, $healthcarePackage) {
            $startDate = now()->startOfDay();

            UserPackage::create([
                'patient_id' => $request->user()->id,
                'package_id' => $healthcarePackage->package_id,
                'start_date' => $startDate,
                'end_date' => $startDate->copy()->addDays($healthcarePackage->duration),
                'status' => 'active',
            ]);
        });

        return redirect()
            ->route('patient.packages.index')
            ->with('success', 'Package registration completed successfully.');
    }
}
