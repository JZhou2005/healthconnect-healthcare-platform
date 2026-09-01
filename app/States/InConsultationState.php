<?php

namespace App\States;

use App\Models\Queue;

class InConsultationState implements QueueState
{
    public function arrive(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('A ticket already in consultation cannot be marked as arrived.');
    }

    public function callNext(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('This ticket is already in consultation.');
    }

    public function complete(Queue $queue): void
    {
        $queue->update(['status' => 'completed', 'completed_at' => now()]);
    }

    public function skip(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('A ticket in consultation cannot be skipped; complete or transfer it instead.');
    }

    public function recall(Queue $queue): void
    {
        $queue->update(['called_at' => now()]);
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
        return 'In Consultation';
    }
}