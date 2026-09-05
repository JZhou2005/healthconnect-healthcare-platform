<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Queue extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'reason',
        'patient_id',
        'doctor_id',
        'ticket_number',
        'sequence_number',
        'status',
        'is_delayed',
        'called_at',
        'completed_at',
        'doctor_notes',
        'transfer_reason',
    ];

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function state(): \App\States\QueueState
    {
        return match ($this->status) {
            'waiting'         => new \App\States\WaitingState(),
            'arrived'         => new \App\States\ArrivedState(),
            'in_consultation' => new \App\States\InConsultationState(),
            'completed'       => new \App\States\CompletedState(),
            'skipped'         => new \App\States\SkippedState(),
            default           => throw new \DomainException("Unknown queue status: {$this->status}"),
        };
    }
}