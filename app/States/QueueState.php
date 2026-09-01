<?php

namespace App\States;

use App\Models\Queue;

interface QueueState
{
    public function arrive(Queue $queue): void;
    public function callNext(Queue $queue): void;
    public function complete(Queue $queue): void;
    public function skip(Queue $queue): void;
    public function recall(Queue $queue): void;
    public function transferOut(Queue $queue, int $targetDoctorId, ?string $reason): void;
    public function label(): string;
}