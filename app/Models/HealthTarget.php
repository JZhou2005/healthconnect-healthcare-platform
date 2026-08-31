<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthTarget extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'target_title',
        'target_category',
        'target_description',
        'target_type',
        'target_value',
        'current_value',
        'unit',
        'frequency',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'target_value' => 'decimal:2',
            'current_value' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function calculatedStatus(): string
    {
        if ($this->status === 'cancelled') {
            return 'cancelled';
        }

        if ($this->current_value !== null && $this->hasReachedTarget()) {
            return 'completed';
        }

        if (today()->lt($this->start_date)) {
            return 'unstarted';
        }

        if (today()->gt($this->end_date)) {
            return 'failed';
        }

        return 'active';
    }

    public function refreshStatus(): void
    {
        $status = $this->calculatedStatus();

        if ($this->status !== $status) {
            $this->update(['status' => $status]);
        }
    }

    private function hasReachedTarget(): bool
    {
        return (float) $this->current_value >= (float) $this->target_value;
    }

    public function progressPercentage(): int
    {
        if ((float) $this->target_value <= 0) {
            return 0;
        }

        return (int) min(100, round(((float) ($this->current_value ?? 0) / (float) $this->target_value) * 100));
    }

    public function displayCategory(): string
    {
        return match ($this->target_category ?? $this->target_type) {
            'steps' => 'Walking Goal',
            'hydration' => 'Drink More Water',
            'sleep' => 'Sleep Goal',
            default => 'Daily Wellness Goal',
        };
    }

    public function displayStatus(): string
    {
        return match ($this->status) {
            'achieved', 'completed' => 'Completed',
            'active' => 'In Progress',
            'unstarted' => 'Not Started',
            'failed' => 'Needs Review',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status),
        };
    }

    public function displayValue(float|int|string|null $value): string
    {
        $number = (float) ($value ?? 0);

        return match ($this->target_category ?? $this->target_type) {
            'steps' => number_format($number).' steps',
            'hydration' => rtrim(rtrim(number_format($number / 1000, 2), '0'), '.').' L',
            'sleep' => rtrim(rtrim(number_format($number, 2), '0'), '.').' hours',
            default => rtrim(rtrim(number_format($number, 2), '0'), '.').' '.$this->unit,
        };
    }
}
