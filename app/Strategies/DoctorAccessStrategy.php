<?php

namespace App\Strategies;

use App\Models\ClinicalEncounter;

class DoctorAccessStrategy implements MedicalDataMaskingStrategy
{
    public function formatRecord(ClinicalEncounter $encounter): array
    {
        return [
            'id' => $encounter->id,
            'record_id' => 'ENC-'.$encounter->id,
            'patient_name' => $encounter->patient->name ?? 'N/A',
            'vitals' => $encounter->vitals,
            'symptoms' => $encounter->symptoms,
            'diagnosis' => $encounter->diagnosis,
            'private_notes' => $encounter->private_notes ?? 'None recorded',
            'encounter_date' => $encounter->encounter_date,
        ];
    }
}
