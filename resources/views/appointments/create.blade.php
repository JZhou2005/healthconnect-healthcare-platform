<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - HealthConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Book a Doctor Appointment</h2>
            <a href="{{ route('slots.index') }}" class="btn btn-outline-secondary">Go to Doctor View (/slots)</a>
        </div>

        <!-- Success & Error Alerts -->
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <!-- Filter / Search Bar -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form action="{{ route('appointments.create') }}" method="GET" class="row g-3">
    <div class="col-md-8">
        <label class="form-label fw-bold">Filter by Department</label>
        <select name="department" class="form-select">
            <option value="">All Departments</option>
            <option value="General Practice" {{ request('department') == 'General Practice' ? 'selected' : '' }}>General Practice</option>
            <option value="Cardiology" {{ request('department') == 'Cardiology' ? 'selected' : '' }}>Cardiology</option>
            <option value="Pediatrics" {{ request('department') == 'Pediatrics' ? 'selected' : '' }}>Pediatrics</option>
            <option value="Dermatology" {{ request('department') == 'Dermatology' ? 'selected' : '' }}>Dermatology</option>
        </select>
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <button type="submit" class="btn btn-primary w-100 me-2">Search Slots</button>
        <a href="{{ route('appointments.create') }}" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>
            </div>
        </div>

        <!-- Available Slots List -->
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Available Real-Time Slots</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Department</th>
                            <th>Date & Start Time</th>
                            <th>End Time</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($slots as $slot)
                            <tr>
                                <td><span class="badge bg-info text-dark">{{ $slot->department }}</span></td>
                                <td>{{ \Carbon\Carbon::parse($slot->start_time)->format('M d, Y - h:i A') }}</td>
                                <td>{{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}</td>
                                <td>
                                    <form action="{{ route('appointments.store') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="slot_id" value="{{ $slot->id }}">
                                        <button type="submit" class="btn btn-success btn-sm">Book Appointment</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    No available slots found for this selection. Go to <a href="{{ route('slots.index') }}">Doctor Management</a> to add new slots!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>