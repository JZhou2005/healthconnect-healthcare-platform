<?php

namespace App\Strategies;

use App\Models\ClinicalEncounter;

interface MedicalDataMaskingStrategy
{
    /**
     * Formats and masks clinical record fields based on role security level.
     */
    public function formatRecord(ClinicalEncounter $encounter): array;
}