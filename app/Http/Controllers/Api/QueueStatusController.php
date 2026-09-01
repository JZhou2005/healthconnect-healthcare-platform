<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Queue;
use Illuminate\Support\Str;

/**
 * Exposes queue ticket status as a JSON web service.
 * Every response follows a consistent envelope:
 *   - status: "success" | "error"
 *   - requestId: unique UUID per request, for tracing/support
 *   - timestamp: ISO 8601 UTC time the response was generated
 *   - data / message: payload on success, human-readable reason on error
 */
class QueueStatusController extends Controller
{
    public function show(string $ticketNumber)
    {
        $requestId = (string) Str::uuid();
        $timestamp = now()->toIso8601String();

        $queue = Queue::with('doctor')
            ->where('ticket_number', $ticketNumber)
            ->whereDate('created_at', today())
            ->first();

        if (!$queue) {
            return response()->json([
                'status'    => 'error',
                'requestId' => $requestId,
                'timestamp' => $timestamp,
                'message'   => "No queue ticket found for #{$ticketNumber} today.",
            ], 404);
        }

        $positionInQueue = null;

        if (in_array($queue->status, ['waiting', 'arrived'])) {
            $positionInQueue = Queue::where('doctor_id', $queue->doctor_id)
                ->whereDate('created_at', today())
                ->whereIn('status', ['waiting', 'arrived'])
                ->where(function ($q) use ($queue) {
                    $q->where('sequence_number', '<', $queue->sequence_number)
                      ->orWhereNull('sequence_number');
                })
                ->count() + 1;
        }

        return response()->json([
            'status'    => 'success',
            'requestId' => $requestId,
            'timestamp' => $timestamp,
            'data' => [
                'ticket_number'          => $queue->ticket_number,
                'queue_status'           => $queue->status,
                'doctor_name'            => $queue->doctor->name ?? null,
                'position_in_queue'      => $positionInQueue,
                'estimated_wait_minutes' => $positionInQueue ? ($positionInQueue - 1) * 10 : null,
            ],
        ]);
    }
}