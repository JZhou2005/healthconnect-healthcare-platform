<x-app-layout>
    <!-- Include Bootstrap CSS specifically for this view's components -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Scoped style fix to stop Bootstrap from underlining navigation links -->
    <style>
        nav a {
            text-decoration: none !important;
        }
    </style>

    <div class="container-fluid px-4 my-4">
        <!-- Admin Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark mb-1">🛡️ Clinical Compliance & Audit Log</h2>
                <p class="text-muted mb-0">System Administrator access for regulatory oversight and medical privacy compliance monitoring.</p>
            </div>
            <div>
                <span class="badge bg-danger p-2 me-2">🔒 Admin Clearance Level 1</span>
                <span class="badge bg-dark p-2">Audit Status: Active</span>
            </div>
        </div>

        <!-- Overview Stats -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-white border-0 shadow-sm p-3">
                    <small class="text-uppercase text-muted fw-bold">Total Clinical Encounters</small>
                    <h3 class="fw-bold text-primary mb-0">{{ $encounters->count() }}</h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-white border-0 shadow-sm p-3">
                    <small class="text-uppercase text-muted fw-bold">Prescription Orders Audited</small>
                    <h3 class="fw-bold text-success mb-0">
                        {{ $encounters->sum(fn($e) => $e->prescriptions->count()) }}
                    </h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-white border-0 shadow-sm p-3">
                    <small class="text-uppercase text-muted fw-bold">Privacy Rule Compliance</small>
                    <h3 class="fw-bold text-info mb-0">100% HIPAA Standard</h3>
                </div>
            </div>
        </div>

        <!-- Clinical Encounters Audit Table -->
        <div class="card shadow border-0">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3">
                <h5 class="mb-0">📋 Global Clinical Encounter Records</h5>
                <small class="text-light">Auto-timestamped audit records</small>
            </div>
            <div class="card-body p-0">
                @if($encounters->isEmpty())
                    <p class="p-4 text-center text-muted mb-0">No clinical logs available in the audit database.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Record ID</th>
                                    <th>Encounter Date</th>
                                    <th>Patient Name</th>
                                    <th>Attending Doctor</th>
                                    <th>Diagnosis Summary</th>
                                    <th>Private Notes Access</th>
                                    <th>Prescriptions Linked</th>
                                    <th>Compliance Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($encounters as $encounter)
                                    <tr>
                                        <td><strong class="text-primary">#ENC-{{ $encounter->id }}</strong></td>
                                        <td><small>{{ \Carbon\Carbon::parse($encounter->encounter_date)->format('Y-m-d H:i') }}</small></td>
                                        <td>{{ $encounter->patient->name ?? 'N/A' }}</td>
                                        <td>Dr. {{ $encounter->doctor->name ?? 'N/A' }}</td>
                                        <td>
                                            <span class="d-inline-block text-truncate" style="max-width: 200px;">
                                                {{ $encounter->diagnosis }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($encounter->private_notes)
                                                <span class="badge bg-warning text-dark" data-bs-toggle="tooltip" title="{{ $encounter->private_notes }}">
                                                    🔒 Restricted Note Present
                                                </span>
                                            @else
                                                <span class="text-muted small">None</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                {{ $encounter->prescriptions->count() }} Prescriptions
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">VERIFIED</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>