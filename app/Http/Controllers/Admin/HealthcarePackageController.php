<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthcarePackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HealthcarePackageController extends Controller
{
    public function index(): View
    {
        $packages = HealthcarePackage::query()
            ->with('createdBy')
            ->withCount(['registrations as active_registrations_count' => fn ($query) => $query->where('status', 'active')])
            ->latest('package_id')
            ->paginate(10);

        return view('admin.packages.index', compact('packages'));
    }

    public function create(): View
    {
        return view('admin.packages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePackage($request);
        $validated['created_by'] = $request->user()->id;

        HealthcarePackage::create($validated);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Healthcare package added successfully.');
    }

    public function edit(HealthcarePackage $healthcarePackage): View
    {
        return view('admin.packages.edit', compact('healthcarePackage'));
    }

    public function update(Request $request, HealthcarePackage $healthcarePackage): RedirectResponse
    {
        $validated = $this->validatePackage($request);
        $healthcarePackage->update($validated);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Healthcare package updated successfully.');
    }

    public function deactivate(HealthcarePackage $healthcarePackage): RedirectResponse
    {
        if (in_array($healthcarePackage->status, ['cancelled', 'inactive'], true)) {
            return back()->with('info', 'The package is already cancelled.');
        }

        $healthcarePackage->update(['status' => 'cancelled']);

        return back()->with('success', 'Healthcare package cancelled successfully.');
    }

    private function validatePackage(Request $request): array
    {
        return $request->validate([
            'package_name' => ['required', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:200'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'duration' => ['required', 'integer', 'min:1', 'max:3650'],
            'status' => ['required', Rule::in(['active', 'cancelled'])],
        ]);
    }

}
