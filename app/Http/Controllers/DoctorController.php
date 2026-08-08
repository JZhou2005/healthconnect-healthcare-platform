<?php

namespace App\Http\Controllers;

use App\Models\Queue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DoctorController extends Controller
{
    /**
     * Display the doctor's queue dashboard.
     */
    public function dashboard()
    {
        $doctorId = Auth::id();

        // Active patient currently in consultation
        $currentPatient = Queue::where('doctor_id', $doctorId)
            ->where('status', 'in_consultation')
            ->whereDate('created_at', now()->today())
            ->first();

        // Patients currently waiting in line
        $waitingQueue = Queue::where('doctor_id', $doctorId)
            ->where('status', 'waiting')
            ->whereDate('created_at', now()->today())
            ->orderBy('id', 'asc')
            ->get();

        // Patients completed today
        $completedQueue = Queue::where('doctor_id', $doctorId)
            ->where('status', 'completed')
            ->whereDate('created_at', now()->today())
            ->latest('completed_at')
            ->get();

        return view('doctor.dashboard', compact('currentPatient', 'waitingQueue', 'completedQueue'));
    }

    /**
     * Call the next waiting patient into consultation.
     */
    public function callNext()
    {
        $doctorId = Auth::id();

        // Prevent calling next if a patient is already in consultation
        $hasActive = Queue::where('doctor_id', $doctorId)
            ->where('status', 'in_consultation')
            ->whereDate('created_at', now()->today())
            ->exists();

        if ($hasActive) {
            return redirect()->back()->with('error', 'Please complete or skip the current consultation before calling the next patient.');
        }

        // Get the next waiting patient
        $nextTicket = Queue::where('doctor_id', $doctorId)
            ->where('status', 'waiting')
            ->whereDate('created_at', now()->today())
            ->orderBy('id', 'asc')
            ->first();

        if (!$nextTicket) {
            return redirect()->back()->with('error', 'There are no patients waiting in the queue.');
        }

        // Update ticket status
        $nextTicket->update([
            'status' => 'in_consultation',
            'called_at' => now(),
        ]);

        return redirect()->back()->with('success', "Ticket {$nextTicket->ticket_number} called into consultation!");
    }

    /**
     * Mark the active consultation as completed.
     */
    public function complete(Queue $queue)
    {
        $queue->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return redirect()->back()->with('success', "Consultation for ticket {$queue->ticket_number} completed.");
    }

    /**
     * Skip a patient ticket (e.g., patient absent).
     */
    public function skip(Queue $queue)
    {
        $queue->update([
            'status' => 'skipped',
        ]);

        return redirect()->back()->with('success', "Ticket {$queue->ticket_number} marked as skipped.");
    }

    /**
 * Toggle the logged-in doctor's queue availability status.
 */
public function toggleAvailability()
{
    /** @var \App\Models\User $doctor */
    $doctor = Auth::user();
    $doctor->is_available = !$doctor->is_available;
    $doctor->save();

    $status = $doctor->is_available ? 'Available (Accepting Tickets)' : 'On Break (Queue Paused)';

    return back()->with('status', "Your status has been updated to: {$status}");
}

}