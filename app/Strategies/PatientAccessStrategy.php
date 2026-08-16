<?php

namespace App\Strategies;

use App\Models\ClinicalEncounter;

class PatientAccessStrategy implements MedicalDataMaskingStrategy
{
    public function formatRecord(ClinicalEncounter $encounter): array
    {
        return [
            'record_id'     => 'ENC-' . $encounter->id,
            'patient_name'  => $encounter->patient->name ?? 'N/A',
            'vitals'        => $encounter->vitals,
            'symptoms'      => $encounter->symptoms,
            'diagnosis'     => $encounter->diagnosis,
            'private_notes' => '🔒 [CONFIDENTIAL - DOCTOR ONLY]',
            'encounter_date'=> $encounter->encounter_date,
        ];
    }
}