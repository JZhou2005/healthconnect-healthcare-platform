<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrescriptionOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'clinical_encounter_id',
        'medication_name',
        'dosage',
        'frequency',
        'duration',
        'instructions',
        'status'
    ];

    // Relationship: Prescription belongs to a Clinical Encounter
    public function clinicalEncounter()
    {
        return $this->belongsTo(ClinicalEncounter::class, 'clinical_encounter_id');
    }
}