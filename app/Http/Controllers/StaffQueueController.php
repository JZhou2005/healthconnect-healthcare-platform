<?php

namespace App\Http\Controllers;

use App\Events\QueueUpdated;
use App\Models\Queue;
use App\Models\UserAuditLog;
use App\States\InvalidQueueTransitionException;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class staffQueueController extends Controller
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
     * Show today's waiting and arrived tickets across every doctor, for front-desk staff
     * to manage physical patient arrival into doctor waiting lines.
     */
    public function index()
    {
        $today = Carbon::today();

        // 1. Tickets waiting for physical check-in / arrival
        $waitingTickets = Queue::with(['patient', 'doctor', 'appointment'])
            ->where('status', 'waiting')
            ->whereDate('created_at', $today)
            ->orderBy('doctor_id')
            ->orderByRaw('CASE WHEN sequence_number IS NULL THEN id ELSE sequence_number END ASC')
            ->get()
            ->groupBy('doctor_id');

        // 2. Tickets already marked as arrived (In Doctor Live Waiting Queue)
        $arrivedTickets = Queue::with(['patient', 'doctor', 'appointment'])
            ->where('status', 'arrived')
            ->whereDate('created_at', $today)
            ->orderBy('doctor_id')
            ->orderBy('updated_at', 'asc')
            ->get()
            ->groupBy('doctor_id');

        return view('staff.dashboard', compact('waitingTickets', 'arrivedTickets'));
    }

    /**
     * Mark a waiting ticket as arrived (State Pattern with direct fallback).
     */
    public function markArrived(Queue $queue)
    {
        DB::beginTransaction();
        try {
            // Attempt State Pattern transition
            if (method_exists($queue, 'state') && $queue->state()) {
                try {
                    $queue->state()->arrive($queue);
                } catch (InvalidQueueTransitionException $e) {
                    // Fallback to direct state transition if state pattern throws transition error
                    $queue->update([
                        'status'     => 'arrived',
                        'arrived_at' => now(),
                    ]);
                }
            } else {
                // Direct update if state pattern method is not available
                $queue->update([
                    'status'     => 'arrived',
                    'arrived_at' => now(),
                ]);
            }

            UserAuditLog::log('QUEUE_MARK_ARRIVED', "Ticket #{$queue->ticket_number} marked as arrived by front desk staff.");

            DB::commit();

            $this->safeBroadcast();

            return back()->with('success', "Ticket #{$queue->ticket_number} marked as arrived and sent to doctor waiting queue.");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to mark ticket arrival in staff controller: ' . $e->getMessage());
            return back()->with('error', 'Could not process arrival state. Please try again.');
        }
    }
}