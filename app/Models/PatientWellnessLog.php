<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientWellnessLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'patient_id',
        'log_date',
        'hydration_ml',
        'hydration_volume_ml',
        'step_count',
        'sleep_hours',
        'weight_kg',
        'blood_glucose_level',
        'mood_note',
        'exercise_minutes',
        'exercise_type',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'hydration_ml' => 'integer',
            'hydration_volume_ml' => 'integer',
            'step_count' => 'integer',
            'sleep_hours' => 'decimal:2',
            'weight_kg' => 'decimal:2',
            'blood_glucose_level' => 'decimal:2',
            'exercise_minutes' => 'integer',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
