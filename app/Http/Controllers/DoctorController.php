<?php

namespace App\Http\Controllers;

use App\Models\Queue;
use App\Models\UserAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Events\QueueUpdated;

class DoctorController extends Controller
{
    /**
     * Safely dispatch real-time broadcast events without breaking the request if Pusher is down or unauthorized.
     */
    private function safeBroadcast()
    {
        try {
            QueueUpdated::dispatch();
        } catch (\Exception $e) {
            Log::error('Pusher broadcasting failed: ' . $e->getMessage());
        }
    }

    /**
     * Display the doctor's queue dashboard.
     */
    public function dashboard()
    {
        $doctorId = Auth::id();

        // Active patient currently in consultation
        $currentPatient = Queue::where('doctor_id', $doctorId)
            ->where('status', 'in_consultation')
            ->whereDate('created_at', Carbon::today())
            ->first();

        // Patients currently waiting or arrived in line
        $waitingQueue = Queue::where('doctor_id', $doctorId)
            ->whereIn('status', ['waiting', 'arrived'])
            ->whereDate('created_at', Carbon::today())
            ->orderBy('id', 'asc')
            ->get();

        // Patients completed today
        $completedQueue = Queue::where('doctor_id', $doctorId)
            ->where('status', 'completed')
            ->whereDate('created_at', Carbon::today())
            ->latest('completed_at')
            ->get();

        // List of other doctors for transfer dropdown
        $otherDoctors = \App\Models\User::where('role', 'doctor')
            ->where('id', '!=', $doctorId)
            ->get();

        return view('doctor.dashboard', compact('currentPatient', 'waitingQueue', 'completedQueue', 'otherDoctors'));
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
            ->whereDate('created_at', Carbon::today())
            ->exists();

        if ($hasActive) {
            return redirect()->back()->with('error', 'Please complete or skip the current consultation before calling the next patient.');
        }

        // Get the next waiting or arrived patient
        $nextTicket = Queue::where('doctor_id', $doctorId)
            ->whereIn('status', ['waiting', 'arrived'])
            ->whereDate('created_at', Carbon::today())
            ->orderBy('id', 'asc')
            ->first();

        if (!$nextTicket) {
            return redirect()->back()->with('error', 'There are no patients waiting in the queue.');
        }

        // Update ticket status
        $nextTicket->update([
            'status'    => 'in_consultation',
            'called_at' => now(),
        ]);

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

        return redirect()->back()->with('success', "Ticket {$nextTicket->ticket_number} called into consultation!");
    }

    /**
     * Mark the active consultation as completed.
     */
    public function complete(Queue $queue)
    {
        $queue->update([
            'status'       => 'completed',
            'completed_at' => now(),
        ]);

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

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

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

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

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

        return back()->with('success', "Your status has been updated to: {$status}");
    }

    /**
     * Push back a patient's position in the waiting line.
     */
    public function pushBack(Request $request, $queueId)
    {
        $request->validate([
            'slots' => 'nullable|integer|min:1|max:10',
        ]);

        $slots = (int) ($request->input('slots', 3));
        $doctorId = Auth::id();
        $today = Carbon::today();

        $queueItem = Queue::where('id', $queueId)
            ->where('doctor_id', $doctorId)
            ->firstOrFail();

        DB::beginTransaction();
        try {
            $currentSequence = $queueItem->sequence_number ?? $queueItem->id;
            $targetSequence = $currentSequence + $slots;

            // Re-sequence tickets
            Queue::where('doctor_id', $doctorId)
                ->whereDate('created_at', $today)
                ->whereIn('status', ['waiting', 'arrived'])
                ->where('id', '>', $queueItem->id)
                ->limit($slots)
                ->increment('id');

            $queueItem->update([
                'status'     => 'waiting',
                'is_delayed' => true,
            ]);

            // Create audit log if table exists
            if (class_exists(UserAuditLog::class)) {
                UserAuditLog::create([
                    'user_id'     => Auth::id(),
                    'action'      => 'QUEUE_PUSH_BACK',
                    'description' => "Ticket {$queueItem->ticket_number} pushed back by {$slots} positions.",
                ]);
            }

            DB::commit();

            // Broadcast Real-Time Update safely
            $this->safeBroadcast();

            return back()->with('success', "Ticket #{$queueItem->ticket_number} pushed back {$slots} positions in queue.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to adjust queue sequence: ' . $e->getMessage());
        }
    }

    /**
     * Change ticket status (e.g., waiting -> arrived).
     */
    public function updateStatus(Request $request, $queueId)
    {
        $request->validate([
            'status' => 'required|in:waiting,arrived,in_consultation,completed,skipped',
        ]);

        $queueItem = Queue::where('id', $queueId)
            ->where('doctor_id', Auth::id())
            ->firstOrFail();

        $queueItem->update([
            'status' => $request->status,
        ]);

        if (class_exists(UserAuditLog::class)) {
            UserAuditLog::create([
                'user_id'     => Auth::id(),
                'action'      => 'QUEUE_STATUS_CHANGE',
                'description' => "Ticket {$queueItem->ticket_number} status updated to '{$request->status}'.",
            ]);
        }

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

        return back()->with('success', "Ticket #{$queueItem->ticket_number} status set to " . strtoupper(str_replace('_', ' ', $request->status)) . ".");
    }

    /**
     * Transfer a ticket to another doctor.
     */
    public function transfer(Request $request, $queueId)
    {
        $request->validate([
            'target_doctor_id' => 'required|exists:users,id',
            'reason'           => 'nullable|string|max:255',
        ]);

        $queueItem = Queue::where('id', $queueId)
            ->where('doctor_id', Auth::id())
            ->firstOrFail();

        DB::beginTransaction();
        try {
            $queueItem->update([
                'doctor_id'       => $request->target_doctor_id,
                'status'          => 'waiting',
                'called_at'       => null,
                'transfer_reason' => $request->reason, // Stores reason for next doctor
            ]);

            if (class_exists(UserAuditLog::class)) {
                UserAuditLog::create([
                    'user_id'     => Auth::id(),
                    'action'      => 'QUEUE_TRANSFER',
                    'description' => "Ticket #{$queueItem->ticket_number} transferred to Doctor ID {$request->target_doctor_id}. Reason: " . ($request->reason ?? 'N/A'),
                ]);
            }

            DB::commit();

            // Broadcast Real-Time Update safely
            $this->safeBroadcast();

            return redirect()->route('doctor.dashboard')->with('success', "Ticket #{$queueItem->ticket_number} transferred successfully.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to transfer ticket: ' . $e->getMessage());
        }
    }

    /**
     * Save doctor's consultation notes for a ticket.
     */
    public function saveNotes(Request $request, $queueId)
    {
        $request->validate([
            'notes' => 'nullable|string',
        ]);

        $queueItem = Queue::where('id', $queueId)
            ->where('doctor_id', Auth::id())
            ->firstOrFail();

        $queueItem->update([
            'doctor_notes' => $request->notes,
        ]);

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

        return back()->with('success', "Consultation notes saved for ticket #{$queueItem->ticket_number}");
    }
}