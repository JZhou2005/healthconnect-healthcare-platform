<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - HealthConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>My Scheduled Appointments</h2>
            <div>
                <a href="{{ route('appointments.create') }}" class="btn btn-primary me-2">+ Book New Appointment</a>
                <a href="{{ route('slots.index') }}" class="btn btn-outline-secondary">Doctor View (/slots)</a>
            </div>
        </div>

        <!-- Alerts -->
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <!-- Bookings Table -->
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="card-title mb-0">Booking Records</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Booking ID</th>
                            <th>Department</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bookings as $booking)
                            <tr>
                                <td><strong>#{{ $booking->id }}</strong></td>
                                <td><span class="badge bg-info text-dark">{{ $booking->slot->department ?? 'N/A' }}</span></td>
                                <td>{{ $booking->slot ? \Carbon\Carbon::parse($booking->slot->start_time)->format('M d, Y - h:i A') : 'N/A' }}</td>
                                <td>{{ $booking->slot ? \Carbon\Carbon::parse($booking->slot->end_time)->format('h:i A') : 'N/A' }}</td>
                                <td>
                                    @if($booking->status == 'Scheduled')
                                        <span class="badge bg-success">Scheduled</span>
                                    @elseif($booking->status == 'Cancelled')
                                        <span class="badge bg-danger">Cancelled</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $booking->status }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($booking->status == 'Scheduled')
                                        <form action="{{ route('appointments.cancel', $booking->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this appointment?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Cancel Booking</button>
                                        </form>
                                    @else
                                        <span class="text-muted small">No action available</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    You have no booked appointments. <a href="{{ route('appointments.create') }}">Book your first appointment now!</a>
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