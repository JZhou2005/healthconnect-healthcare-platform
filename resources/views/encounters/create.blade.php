<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Consultation Log - HealthConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container my-5">
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">🩺 Doctor Consultation Log</h4>
        </div>
        <div class="card-body">
            <form action="{{ route('encounters.store') }}" method="POST">
                @csrf <!-- Defense against Cross-Site Request Forgery (CSRF) attacks -->

                <div class="mb-3">
                    <label for="patient_id" class="form-label">Select Patient</label>
                    <select name="patient_id" id="patient_id" class="form-select" required>
                        <option value="">-- Choose Patient --</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}">{{ $patient->name }} (ID: {{ $patient->id }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="encounter_date" class="form-label">Consultation Date & Time</label>
                    <input type="datetime-local" name="encounter_date" id="encounter_date" class="form-control" value="{{ date('Y-m-d\TH:i') }}" required>
                </div>

                <div class="mb-3">
                    <label for="vitals" class="form-label">Vitals</label>
                    <input type="text" name="vitals" id="vitals" class="form-control" placeholder="e.g., BP: 120/80 mmHg, Pulse: 72 bpm, Temp: 36.6°C" required>
                </div>

                <div class="mb-3">
                    <label for="symptoms" class="form-label">Symptoms</label>
                    <textarea name="symptoms" id="symptoms" class="form-control" rows="3" placeholder="Describe patient symptoms..." required></textarea>
                </div>

                <div class="mb-3">
                    <label for="diagnosis" class="form-label">Clinical Diagnosis</label>
                    <textarea name="diagnosis" id="diagnosis" class="form-control" rows="3" placeholder="Enter clinical diagnosis findings..." required></textarea>
                </div>

                <div class="mb-3">
                    <label for="private_notes" class="form-label text-danger">Private Treatment Notes (Confidential - Doctor/Admin Only)</label>
                    <textarea name="private_notes" id="private_notes" class="form-control" rows="2" placeholder="Confidential medical notes for internal use only..."></textarea>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="{{ route('encounters.index') }}" class="btn btn-secondary">Back to List</a>
                    <button type="submit" class="btn btn-success">Save Consultation Log</button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>