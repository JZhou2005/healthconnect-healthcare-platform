<?php

namespace App\Http\Controllers;

use App\Events\QueueUpdated;
use App\Models\Queue;
use App\Models\User;
use App\Models\UserAuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\States\InvalidQueueTransitionException;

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
        $currentPatient = Queue::with(['patient', 'appointment'])
            ->where('doctor_id', $doctorId)
            ->where('status', 'in_consultation')
            ->whereDate('created_at', Carbon::today())
            ->first();

        // Patients waiting ordered strictly by active sequence
        $waitingQueue = Queue::with(['patient', 'appointment'])
            ->where('doctor_id', $doctorId)
            ->whereIn('status', ['waiting', 'arrived'])
            ->whereDate('created_at', Carbon::today())
            ->orderByRaw('CASE WHEN sequence_number IS NULL THEN id ELSE sequence_number END ASC')
            ->orderBy('id', 'asc')
            ->get();

        // Patients completed today
        $completedQueue = Queue::with('patient')
            ->where('doctor_id', $doctorId)
            ->where('status', 'completed')
            ->whereDate('created_at', Carbon::today())
            ->latest('completed_at')
            ->get();

        // List of other doctors for transfer dropdown
        $otherDoctors = User::where('role', 'doctor')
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

        // Fetch the next ticket using the correct sequence ordering
        $nextTicket = Queue::where('doctor_id', $doctorId)
            ->whereIn('status', ['waiting', 'arrived'])
            ->whereDate('created_at', Carbon::today())
            ->orderByRaw('CASE WHEN sequence_number IS NULL THEN id ELSE sequence_number END ASC')
            ->orderBy('id', 'asc')
            ->first();

        if (!$nextTicket) {
            return redirect()->back()->with('error', 'There are no patients waiting in the queue.');
        }

        // Update ticket status via its current State (State Pattern)
        try {
            $nextTicket->state()->callNext($nextTicket);
        } catch (InvalidQueueTransitionException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        // Audit Log
        UserAuditLog::log('QUEUE_CALL_NEXT', "Called ticket #{$nextTicket->ticket_number} into consultation.");

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

        return redirect()->back()->with('success', "Ticket {$nextTicket->ticket_number} called into consultation!");
    }

    /**
     * Mark the active consultation as completed.
     */
    public function complete(Queue $queue)
    {
        // Ownership check
        if ($queue->doctor_id !== Auth::id()) {
            return back()->with('error', 'Unauthorized queue action.');
        }

        // Update ticket status via its current State (State Pattern)
        try {
            $queue->state()->complete($queue);
        } catch (InvalidQueueTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Audit Log
        UserAuditLog::log('QUEUE_COMPLETED', "Completed consultation for ticket #{$queue->ticket_number}.");

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

        return redirect()->back()->with('success', "Consultation for ticket {$queue->ticket_number} completed.");
    }

    /**
     * Skip a patient ticket (e.g., patient absent).
     */
    public function skip(Queue $queue)
    {
        // Ownership check
        if ($queue->doctor_id !== Auth::id()) {
            return back()->with('error', 'Unauthorized queue action.');
        }

        // Update ticket status via its current State (State Pattern)
        try {
            $queue->state()->skip($queue);
        } catch (InvalidQueueTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Audit Log
        UserAuditLog::log('QUEUE_SKIPPED', "Skipped ticket #{$queue->ticket_number}.");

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

        // Audit Log
        UserAuditLog::log('DOCTOR_AVAILABILITY_TOGGLE', "Doctor changed availability status to: {$status}");

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

        return back()->with('success', "Your status has been updated to: {$status}");
    }

    /**
     * Push back a patient's position in the waiting line (Queue Delay Management).
     */
    public function pushBack(Request $request, Queue $queue)
    {
        if ($queue->doctor_id !== Auth::id()) {
            return back()->with('error', 'Unauthorized queue action.');
        }

        $slots = (int) ($request->input('slots', 3));
        $doctorId = Auth::id();

        DB::beginTransaction();
        try {
            // Retrieve all waiting/arrived patients for today
            $tickets = Queue::where('doctor_id', $doctorId)
                ->whereDate('created_at', Carbon::today())
                ->whereIn('status', ['waiting', 'arrived'])
                ->orderByRaw('CASE WHEN sequence_number IS NULL OR sequence_number = 0 THEN id ELSE sequence_number END ASC')
                ->get();

            // Locate the item index in current waiting collection
            $currentIndex = $tickets->search(fn($item) => $item->id === $queue->id);

            if ($currentIndex !== false) {
                // Remove the target ticket from its current position
                $itemToMove = $tickets->splice($currentIndex, 1)->first();

                // Calculate target insertion index
                $targetIndex = min($currentIndex + $slots, $tickets->count());

                // Insert ticket back into collection at pushed back position
                $tickets->splice($targetIndex, 0, [$itemToMove]);

                // Force save new sequence order directly to DB
                foreach ($tickets as $order => $ticket) {
                    $ticket->sequence_number = $order + 1;
                    if ($ticket->id === $queue->id) {
                        $ticket->is_delayed = true;
                    }
                    $ticket->save();
                }
            }

            // Audit Log
            UserAuditLog::log('QUEUE_PUSH_BACK', "Ticket #{$queue->ticket_number} pushed back by {$slots} positions.");

            DB::commit();

            // Broadcast Real-Time Update safely
            $this->safeBroadcast();

            return back()->with('success', "Ticket #{$queue->ticket_number} pushed back successfully.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to adjust queue sequence: ' . $e->getMessage());
        }
    }

    /**
     * Change ticket status (e.g., waiting -> arrived).
     */
    public function updateStatus(Request $request, Queue $queue)
    {
        if ($queue->doctor_id !== Auth::id()) {
            return back()->with('error', 'Unauthorized queue action.');
        }

        $request->validate([
            'status' => 'required|in:waiting,arrived,in_consultation,completed,skipped',
        ]);

        // Route the requested status through the current State so illegal
        // transitions (e.g. waiting -> completed) are rejected instead of
        // being written to the database blindly (State Pattern).
        try {
            match ($request->status) {
                'in_consultation' => $queue->state()->callNext($queue),
                'completed'       => $queue->state()->complete($queue),
                'skipped'         => $queue->state()->skip($queue),
                default           => throw new InvalidQueueTransitionException(
                    "Manually setting status to '{$request->status}' isn't supported here."
                ),
            };
        } catch (InvalidQueueTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Audit Log
        UserAuditLog::log('QUEUE_STATUS_CHANGE', "Ticket #{$queue->ticket_number} status updated to '{$request->status}'.");

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

        return back()->with('success', "Ticket #{$queue->ticket_number} status set to " . strtoupper(str_replace('_', ' ', $request->status)) . ".");
    }

    /**
     * Transfer a ticket to another doctor.
     */
    public function transfer(Request $request, Queue $queue)
    {
        if ($queue->doctor_id !== Auth::id()) {
            return back()->with('error', 'Unauthorized queue action.');
        }

        $request->validate([
            'target_doctor_id' => 'required|exists:users,id',
            'reason'           => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            // Update ticket status via its current State (State Pattern)
            $queue->state()->transferOut($queue, (int) $request->target_doctor_id, $request->reason);

            // Audit Log
            UserAuditLog::log('QUEUE_TRANSFER', "Ticket #{$queue->ticket_number} transferred to Doctor ID {$request->target_doctor_id}. Reason: " . ($request->reason ?? 'N/A'));

            DB::commit();

            // Broadcast Real-Time Update safely
            $this->safeBroadcast();

            return redirect()->route('doctor.dashboard')->with('success', "Ticket #{$queue->ticket_number} transferred successfully.");

        } catch (InvalidQueueTransitionException $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to transfer ticket: ' . $e->getMessage());
        }
    }

    /**
     * Save doctor's consultation notes for a ticket.
     */
    public function saveNotes(Request $request, Queue $queue)
    {
        if ($queue->doctor_id !== Auth::id()) {
            return back()->with('error', 'Unauthorized queue action.');
        }

        $request->validate([
            'notes' => 'nullable|string',
        ]);

        $queue->update([
            'doctor_notes' => $request->notes,
        ]);

        // Audit Log
        UserAuditLog::log('QUEUE_NOTES_SAVED', "Consultation notes saved for ticket #{$queue->ticket_number}.");

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

        return back()->with('success', "Consultation notes saved for ticket #{$queue->ticket_number}");
    }

    /**
     * Re-call the active consultation ticket (re-triggers audio/display announcement).
     */
    public function reCall(Queue $queue)
    {
        // Ownership check
        if ($queue->doctor_id !== Auth::id()) {
            return back()->with('error', 'Unauthorized queue action.');
        }

        // Update ticket status via its current State (State Pattern).
        // InConsultationState is the only state that allows recall(); every
        // other state throws, replacing the old manual status !== check.
        try {
            $queue->state()->recall($queue);
        } catch (InvalidQueueTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Audit Log
        UserAuditLog::log('QUEUE_RECALL', "Ticket #{$queue->ticket_number} recalled into consultation.");

        // Broadcast Real-Time Update safely
        $this->safeBroadcast();

        return back()->with('success', "Ticket {$queue->ticket_number} recalled!");
    }
}