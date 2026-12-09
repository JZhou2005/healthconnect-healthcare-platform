<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'clinical_encounter_id',
        'medication_name',
        'medication_id',
        'dosage',
        'frequency',
        'duration',
        'instructions',
        'status',
    ];

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }

    public function clinicalEncounter(): BelongsTo
    {
        return $this->belongsTo(ClinicalEncounter::class, 'clinical_encounter_id');
    }
}
