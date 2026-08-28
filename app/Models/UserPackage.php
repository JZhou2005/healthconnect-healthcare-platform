<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPackage extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $primaryKey = 'user_package_id';

    protected $fillable = [
        'patient_id',
        'package_id',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function healthcarePackage(): BelongsTo
    {
        return $this->belongsTo(HealthcarePackage::class, 'package_id', 'package_id');
    }
}
