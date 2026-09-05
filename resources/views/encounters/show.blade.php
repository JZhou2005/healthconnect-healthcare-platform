<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultation Details & Prescriptions - HealthConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container my-5">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <!-- Consultation Basic Details -->
    <div class="card shadow mb-4">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">📋 Clinical Record #{{ $encounter->id }}</h5>
            <span class="badge bg-info">{{ $encounter->encounter_date }}</span>
        </div>
        <div class="card-body">
            <!-- Navigation Action Buttons -->
            <div class="d-flex gap-2 mb-3">
                <a href="{{ route('encounters.index') }}" class="btn btn-outline-secondary btn-sm">
                    &larr; Back to All Consultation Records
                </a>
                <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">
                    🏠 Back to Dashboard
                </a>
            </div>

            <div class="row mb-3">
                <div class="col-md-6"><strong>Patient Name:</strong> {{ $encounter->patient->name ?? 'N/A' }}</div>
                <div class="col-md-6"><strong>Attending Doctor:</strong> Dr. {{ $encounter->doctor->name ?? 'N/A' }}</div>
            </div>
            <hr>
            <p><strong>Vitals:</strong> <span class="badge bg-secondary">{{ $encounter->vitals }}</span></p>
            <p><strong>Symptoms:</strong> {{ $encounter->symptoms }}</p>
            <p><strong>Clinical Diagnosis:</strong> {{ $encounter->diagnosis }}</p>
            @if($encounter->private_notes)
                <div class="alert alert-warning">
                    <strong>🔒 Private Treatment Notes:</strong> {{ $encounter->private_notes }}
                </div>
            @endif
        </div>
    </div>

    <!-- Linked Digital Prescriptions -->
    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">💊 Linked Digital Prescription Orders</h5>
            <a href="{{ route('prescriptions.create', ['encounter_id' => $encounter->id]) }}" class="btn btn-light btn-sm">+ Issue New Prescription</a>
        </div>
        <div class="card-body">
            @if($encounter->prescriptions->isEmpty())
                <p class="text-muted mb-0">No prescription orders issued for this consultation yet.</p>
            @else
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Medication Name</th>
                            <th>Dosage</th>
                            <th>Frequency</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($encounter->prescriptions as $prescription)
                            <tr>
                                <td><strong>{{ $prescription->medication_name }}</strong></td>
                                <td>{{ $prescription->dosage }}</td>
                                <td>{{ $prescription->frequency }}</td>
                                <td>{{ $prescription->duration }}</td>
                                <td>
                                    <span class="badge 
                                        {{ $prescription->status == 'ISSUED' ? 'bg-success' : ($prescription->status == 'AUTHORIZED' ? 'bg-info' : 'bg-warning') }}">
                                        {{ $prescription->status }}
                                    </span>
                                </td>
                                <td>
                                    @if($prescription->status != 'ISSUED')
                                        <form action="{{ route('prescriptions.updateStatus', $prescription->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="ISSUED">
                                            <button type="submit" class="btn btn-sm btn-outline-success">Authorize & Issue</button>
                                        </form>
                                    @else
                                        <span class="text-success small">✓ Officially Issued</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
</body>
</html>