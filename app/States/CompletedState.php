<?php

namespace App\States;

use App\Models\Queue;

class CompletedState implements QueueState
{
    public function arrive(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('A completed ticket cannot be marked as arrived.');
    }

    public function callNext(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('A completed ticket cannot be called again.');
    }

    public function complete(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('This ticket has already been completed.');
    }

    public function skip(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('A completed ticket cannot be skipped.');
    }

    public function recall(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('A completed ticket cannot be recalled.');
    }

    public function transferOut(Queue $queue, int $targetDoctorId, ?string $reason): void
    {
        throw new InvalidQueueTransitionException('A completed ticket cannot be transferred.');
    }

    public function label(): string
    {
        return 'Completed';
    }
}