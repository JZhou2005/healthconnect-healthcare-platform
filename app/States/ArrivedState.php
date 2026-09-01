<?php

namespace App\States;

use App\Models\Queue;

class ArrivedState implements QueueState
{
    public function arrive(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('This ticket has already been marked as arrived.');
    }

    public function callNext(Queue $queue): void
    {
        $queue->update(['status' => 'in_consultation', 'called_at' => now()]);
    }

    public function complete(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('An arrived ticket must be called before it can be completed.');
    }

    public function skip(Queue $queue): void
    {
        $queue->update(['status' => 'skipped']);
    }

    public function recall(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('Only a ticket currently in consultation can be recalled.');
    }

    public function transferOut(Queue $queue, int $targetDoctorId, ?string $reason): void
    {
        $queue->update([
            'doctor_id' => $targetDoctorId,
            'status' => 'waiting',
            'called_at' => null,
            'transfer_reason' => $reason,
        ]);
    }

    public function label(): string
    {
        return 'Arrived';
    }
}