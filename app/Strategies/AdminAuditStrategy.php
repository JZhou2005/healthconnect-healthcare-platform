<?php

namespace App\Strategies;

use App\Models\ClinicalEncounter;

class AdminAuditStrategy implements MedicalDataMaskingStrategy
{
    public function formatRecord(ClinicalEncounter $encounter): array
    {
        $words = preg_split('/\s+/u', trim($encounter->patient?->name ?? 'Anonymous'));
        $maskedName = implode(' ', array_map(fn ($word) => mb_substr($word, 0, 1).str_repeat('*', max(0, mb_strlen($word) - 1)), $words));
        $maskedId = 'ENC-'.strtoupper(substr(hash_hmac('sha256', (string) $encounter->id, (string) config('app.key')), 0, 12));

        return [
            'id' => $maskedId,
            'record_id' => $maskedId,
            'patient_name' => $maskedName,
            'vitals' => $encounter->vitals,
            'symptoms' => $encounter->symptoms,
            'diagnosis' => $encounter->diagnosis,
            'private_notes' => '[REDACTED]',
            'private_note_status' => filled($encounter->private_notes) ? 'Recorded - redacted' : 'Not recorded',
            'encounter_date' => $encounter->encounter_date,
        ];
    }
}
