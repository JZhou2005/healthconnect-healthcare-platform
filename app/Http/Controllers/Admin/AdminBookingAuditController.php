<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\Request;

class AdminBookingAuditController extends Controller
{
    /**
     * Audit global booking records with live filters
     */
    public function index(Request $request)
    {
        // Case-insensitive authorization check
        if (!auth()->check() || !in_array(strtolower(auth()->user()->role ?? ''), ['admin', 'administrator'])) {
            abort(403, 'UNAUTHORIZED ACCESS.');
        }

        $query = Appointment::with(['doctor', 'patient']);

        // Filter by Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by Doctor
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        // Filter by Date
        if ($request->filled('date')) {
            $query->where('appointment_date', $request->date);
        }

        // Search Patient Name or Email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        $appointments = $query->orderBy('appointment_date', 'desc')
            ->orderBy('appointment_time', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Fetch doctors with case-insensitive role match
        $doctors = User::whereRaw('LOWER(role) = ?', ['doctor'])->orderBy('name')->get();

        return view('admin.bookings.audit', compact('appointments', 'doctors'));
    }

    /**
     * Override booking status (e.g., Complete, Cancel, No-Show)
     */
    public function updateStatus(Request $request, $id)
    {
        if (!auth()->check() || !in_array(strtolower(auth()->user()->role ?? ''), ['admin', 'administrator'])) {
            abort(403, 'UNAUTHORIZED ACCESS.');
        }

        $request->validate(['status' => 'required|in:pending,scheduled,completed,cancelled']);

        $appointment = Appointment::findOrFail($id);
        $appointment->update(['status' => $request->status]);

        return back()->with('success', "Booking #{$id} status updated to " . ucfirst($request->status));
    }

    /**
     * JSON feed for Calendar Dashboard integration
     */
    public function calendarEvents(Request $request)
    {
        $user = auth()->user();
        $query = Appointment::with(['doctor', 'patient']);

        $userRole = strtolower($user->role ?? '');

        if ($userRole === 'doctor') {
            $query->where('doctor_id', $user->id);
        } elseif ($userRole === 'patient') {
            $query->where('patient_id', $user->id);
        } // Admin sees all global bookings

        $events = $query->where('status', '!=', 'cancelled')->get()->map(function ($app) {
            $start = $app->appointment_date . 'T' . $app->appointment_time;
            return [
                'id'    => $app->id,
                'title' => "Appt #{$app->id} - " . ($app->doctor->name ?? 'Doctor'),
                'start' => $start,
                'color' => $app->status === 'completed' ? '#10B981' : '#3B82F6',
            ];
        });

        return response()->json($events);
    }
}