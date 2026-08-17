<?php

namespace App\Strategies;

use App\Models\ClinicalEncounter;

class AdminAuditStrategy implements MedicalDataMaskingStrategy
{
    public function formatRecord(ClinicalEncounter $encounter): array
    {
        $rawName = $encounter->patient->name ?? 'Anonymous';
        // Mask patient name (e.g., "John Doe" -> "J*** D***")
        $maskedName = preg_replace('/(?<=^.| )./u', '*', $rawName);

        return [
            'record_id'     => 'ENC-' . $encounter->id,
            'patient_name'  => $maskedName . ' (PII Protected)',
            'vitals'        => $encounter->vitals,
            'symptoms'      => $encounter->symptoms,
            'diagnosis'     => $encounter->diagnosis,
            'private_notes' => '[REDACTED FOR REGULATORY AUDIT]',
            'encounter_date'=> $encounter->encounter_date,
        ];
    }
}