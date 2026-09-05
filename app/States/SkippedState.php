<?php

namespace App\States;

use App\Models\Queue;

class SkippedState implements QueueState
{
    public function arrive(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('A skipped ticket cannot be marked as arrived; it must be re-queued first.');
    }

    public function callNext(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('A skipped ticket cannot be called; it must be re-queued first.');
    }

    public function complete(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('A skipped ticket cannot be completed.');
    }

    public function skip(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('This ticket has already been skipped.');
    }

    public function recall(Queue $queue): void
    {
        throw new InvalidQueueTransitionException('A skipped ticket cannot be recalled.');
    }

    public function transferOut(Queue $queue, int $targetDoctorId, ?string $reason): void
    {
        throw new InvalidQueueTransitionException('A skipped ticket cannot be transferred.');
    }

    public function label(): string
    {
        return 'Skipped';
    }
}