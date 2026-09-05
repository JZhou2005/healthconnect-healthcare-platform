<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issue Digital Prescription - HealthConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container my-5">
    <div class="card shadow">
        <div class="card-header bg-success text-white">
            <h4 class="mb-0">💊 Digital Prescription Order</h4>
        </div>
        <div class="card-body">
            <p class="text-muted">Issuing prescription for Consultation Record <strong>#{{ $encounter->id }}</strong> (Patient: {{ $encounter->patient->name ?? 'N/A' }})</p>

            {{-- Display Validation Errors Summary --}}
            @if ($errors->any())
                <div class="alert alert-danger mb-4">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('prescriptions.store') }}" method="POST">
                @csrf
                <input type="hidden" name="clinical_encounter_id" value="{{ $encounter->id }}">

                <!-- Medication Selection Dropdown from Database -->
                <div class="mb-3">
                    <label for="medication_name" class="form-label">Select Medication (Pharmacy Stock Inventory)</label>
                    <select name="medication_name" id="medication_name" class="form-select @error('medication_name') is-invalid @enderror" required onchange="updateDosagePlaceholder(this)">
                        <option value="">-- Choose Available Medication --</option>
                        @foreach($medications as $med)
                            <option value="{{ $med->name }}" data-dosage="{{ $med->dosage_unit }}" {{ old('medication_name') == $med->name ? 'selected' : '' }}>
                                {{ $med->name }} ({{ $med->dosage_unit }}) — Available Stock: {{ $med->stock_quantity }} units
                            </option>
                        @endforeach
                    </select>
                    @error('medication_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="dosage" class="form-label">Dosage</label>
                        <input type="text" name="dosage" id="dosage" class="form-control @error('dosage') is-invalid @enderror" value="{{ old('dosage') }}" placeholder="e.g., 1 tablet / 500mg" required>
                        @error('dosage')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="frequency" class="form-label">Frequency</label>
                        <input type="text" name="frequency" id="frequency" class="form-control @error('frequency') is-invalid @enderror" value="{{ old('frequency') }}" placeholder="e.g., 3 times daily after meals" required>
                        @error('frequency')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="duration" class="form-label">Duration</label>
                        <input type="text" name="duration" id="duration" class="form-control @error('duration') is-invalid @enderror" value="{{ old('duration') }}" placeholder="e.g., 7 days" required>
                        @error('duration')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="instructions" class="form-label">Special Instructions</label>
                    <textarea name="instructions" id="instructions" class="form-control @error('instructions') is-invalid @enderror" rows="2" placeholder="e.g., May cause mild drowsiness, take with food...">{{ old('instructions') }}</textarea>
                    @error('instructions')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label">Initial Prescription Status</label>
                    <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                        <option value="DRAFT" {{ old('status') == 'DRAFT' ? 'selected' : '' }}>DRAFT</option>
                        <option value="AUTHORIZED" {{ old('status') == 'AUTHORIZED' ? 'selected' : '' }}>AUTHORIZED</option>
                        <option value="ISSUED" {{ old('status', 'ISSUED') == 'ISSUED' ? 'selected' : '' }}>ISSUED</option>
                    </select>
                    @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-between">
                    <a href="{{ route('encounters.show', $encounter->id) }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-success">Submit & Attach Prescription</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function updateDosagePlaceholder(selectElement) {
        const selectedOption = selectElement.options[selectElement.selectedIndex];
        const dosageUnit = selectedOption.getAttribute('data-dosage');
        const dosageInput = document.getElementById('dosage');
        
        if (dosageUnit && !dosageInput.value) {
            dosageInput.value = '1 ' + dosageUnit;
        }
    }
</script>
</body>
</html>