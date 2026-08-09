<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    //
}

use App\Models\Queue;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AppointmentController extends Controller
{
    /**
     * Display Patient Dashboard
     */
    public function index()
    {
        // 1. Fetch active ticket for today
        $activeTicket = Queue::with('doctor')
            ->where('patient_id', Auth::id())
            ->whereDate('created_at', now()->today())
            ->whereIn('status', ['waiting', 'in_consultation'])
            ->first();

        // 2. Fetch ONLY available doctors
        $availableDoctors = User::where('role', 'doctor')
            ->where('is_available', true)
            ->get();

        // 3. Explicitly pass BOTH variables to the Blade view
        return view('patient.dashboard', [
            'activeTicket' => $activeTicket,
            'availableDoctors' => $availableDoctors,
        ]);
    }

    /**
     * Store a new ticket
     */
    public function store(Request $request)
    {
        $request->validate([
            'doctor_id' => 'required|exists:users,id',
            'reason' => 'nullable|string|max:255',
        ]);

        $doctor = User::where('id', $request->doctor_id)
            ->where('role', 'doctor')
            ->firstOrFail();

        if (!$doctor->is_available) {
            return back()->with('error', "Dr. {$doctor->name} is currently on break. Please select an available doctor.");
        }

        $hasActive = Queue::where('patient_id', Auth::id())
            ->whereDate('created_at', now()->today())
            ->whereIn('status', ['waiting', 'in_consultation'])
            ->exists();

        if ($hasActive) {
            return back()->with('error', 'You already have an active queue ticket today!');
        }

        $todayCount = Queue::whereDate('created_at', now()->today())->count();
        $ticketNumber = 'A-' . str_pad($todayCount + 1, 3, '0', STR_PAD_LEFT);

        Queue::create([
            'ticket_number' => $ticketNumber,
            'patient_id' => Auth::id(),
            'doctor_id' => $request->doctor_id,
            'reason' => $request->reason,
            'status' => 'waiting',
        ]);

        return back()->with('status', "Ticket {$ticketNumber} issued successfully!");
    }
}
 b45d71449fb562690e1b9398895c82ba71ee3e66
