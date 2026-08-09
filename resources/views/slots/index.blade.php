<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Provider Slots - HealthConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <h2 class="mb-4">Doctor Schedule & Slot Management</h2>

        <!-- Success/Error Notifications -->
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <!-- Validation Errors Banner -->
        @if($errors->any())
            <div class="alert alert-danger">
                <strong class="d-block mb-1">Please fix the following errors:</strong>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row">
            <!-- Form: Create New Slot -->
            <div class="col-md-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Add Available Slot</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('slots.store') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Department</label>
                                <select name="department" class="form-select" required>
                                    <option value="General Practice" {{ old('department') == 'General Practice' ? 'selected' : '' }}>General Practice</option>
                                    <option value="Cardiology" {{ old('department') == 'Cardiology' ? 'selected' : '' }}>Cardiology</option>
                                    <option value="Pediatrics" {{ old('department') == 'Pediatrics' ? 'selected' : '' }}>Pediatrics</option>
                                    <option value="Dermatology" {{ old('department') == 'Dermatology' ? 'selected' : '' }}>Dermatology</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Start Time</label>
                                <input type="datetime-local" name="start_time" class="form-control" value="{{ old('start_time') }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">End Time</label>
                                <input type="datetime-local" name="end_time" class="form-control" value="{{ old('end_time') }}" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Create Slot</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Table: Existing Slots -->
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">
                        <h5 class="card-title mb-0">Available Provider Slots</h5>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Department</th>
                                    <th>Start Time</th>
                                    <th>End Time</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($slots as $slot)
                                    <tr>
                                        <td>{{ $slot->department }}</td>
                                        <td>{{ \Carbon\Carbon::parse($slot->start_time)->format('M d, Y h:i A') }}</td>
                                        <td>{{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}</td>
                                        <td>
                                            @if($slot->is_booked)
                                                <span class="badge bg-danger">Booked</span>
                                            @else
                                                <span class="badge bg-success">Available</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(!$slot->is_booked)
                                                <form action="{{ route('slots.destroy', $slot->id) }}" method="POST" onsubmit="return confirm('Delete this slot?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-3 text-muted">No slots created yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>