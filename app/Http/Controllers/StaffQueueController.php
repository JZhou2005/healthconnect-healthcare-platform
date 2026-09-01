<?php

namespace App\Http\Controllers;

use App\Events\QueueUpdated;
use App\Models\Queue;
use App\Models\UserAuditLog;
use App\States\InvalidQueueTransitionException;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class StaffQueueController extends Controller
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
     * Show today's waiting tickets across every doctor, for front-desk staff
     * to mark patients as physically arrived.
     */
    public function index()
    {
        $waitingTickets = Queue::with(['patient', 'doctor'])
            ->where('status', 'waiting')
            ->whereDate('created_at', Carbon::today())
            ->orderBy('doctor_id')
            ->orderByRaw('CASE WHEN sequence_number IS NULL THEN id ELSE sequence_number END ASC')
            ->get()
            ->groupBy('doctor_id');

        return view('staff.dashboard', compact('waitingTickets'));
    }

    /**
     * Mark a waiting ticket as arrived (State Pattern).
     */
    public function markArrived(Queue $queue)
    {
        try {
            $queue->state()->arrive($queue);
        } catch (InvalidQueueTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }

        UserAuditLog::log('QUEUE_MARK_ARRIVED', "Ticket #{$queue->ticket_number} marked as arrived by front desk.");

        $this->safeBroadcast();

        return back()->with('success', "Ticket #{$queue->ticket_number} marked as arrived.");
    }
}