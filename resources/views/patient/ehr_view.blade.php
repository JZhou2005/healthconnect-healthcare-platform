<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Electronic Health Record (EHR) - HealthConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container my-5">
    
    <!-- EHR Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-primary mb-1">📂 Electronic Health Record (EHR) Portal</h2>
            <p class="text-muted mb-0">View your personal consultation history and drug dosage guides securely.</p>
        </div>
        <span class="badge bg-success p-2">🔒 Secure Patient Portal</span>
    </div>

    @if($encounters->isEmpty())
        <div class="card shadow-sm text-center p-5">
            <h5 class="text-muted mb-0">No historical clinical records found for your account.</h5>
        </div>
    @else
        @foreach($encounters as $encounter)
            <div class="card shadow mb-4">
                <!-- Encounter Summary Header -->
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 text-dark">
                        🩺 Consultation Date: <strong>{{ \Carbon\Carbon::parse($encounter->encounter_date)->format('M d, Y - h:i A') }}</strong>
                    </h5>
                    <span class="badge bg-info text-dark">Attending: Dr. {{ $encounter->doctor->name ?? 'N/A' }}</span>
                </div>

                <div class="card-body">
                    <!-- Vitals & Diagnosis -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded">
                                <strong class="text-secondary">Vital Signs Recorded:</strong>
                                <p class="mb-0 fw-semibold text-dark">{{ $encounter->vitals }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded">
                                <strong class="text-secondary">Reported Symptoms:</strong>
                                <p class="mb-0 text-dark">{{ $encounter->symptoms }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <h6 class="fw-bold text-primary">Clinical Diagnosis:</h6>
                        <p class="p-3 border-start border-4 border-primary bg-light rounded text-dark">
                            {{ $encounter->diagnosis }}
                        </p>
                    </div>

                    <!-- Private Doctor Notes Area (Displays Masked Text via Strategy Pattern) -->
                    <div class="mb-4">
                        <h6 class="fw-bold text-danger">Doctor Confidential Notes:</h6>
                        <div class="p-3 bg-light border border-warning rounded text-dark fw-semibold">
                            {{ $encounter->private_notes }}
                        </div>
                    </div>

                    <!-- Drug Dosage Guides & Prescriptions -->
                    <h6 class="fw-bold text-success mb-3">💊 Prescribed Medications & Dosage Guide</h6>
                    
                    @if($encounter->prescriptions->isEmpty())
                        <p class="text-muted small">No medications were prescribed during this clinical encounter.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover table-striped align-middle border">
                                <thead class="table-success">
                                    <tr>
                                        <th>Medication</th>
                                        <th>Dosage</th>
                                        <th>Frequency</th>
                                        <th>Duration</th>
                                        <th>Dosage & Usage Instructions</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($encounter->prescriptions as $prescription)
                                        <tr>
                                            <td><strong class="text-dark">{{ $prescription->medication_name }}</strong></td>
                                            <td><span class="badge bg-secondary">{{ $prescription->dosage }}</span></td>
                                            <td>{{ $prescription->frequency }}</td>
                                            <td>{{ $prescription->duration }}</td>
                                            <td>
                                                @if($prescription->instructions)
                                                    <small class="text-muted">ℹ️ {{ $prescription->instructions }}</small>
                                                @else
                                                    <small class="text-muted">Standard daily dosage as directed.</small>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge {{ $prescription->status == 'ISSUED' ? 'bg-success' : 'bg-warning' }}">
                                                    {{ $prescription->status }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    @endif
</div>
</body>
</html>