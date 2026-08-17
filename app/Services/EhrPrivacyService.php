<?php

namespace App\Services;

use App\Models\ClinicalEncounter;
use App\Strategies\MedicalDataMaskingStrategy;

class EhrPrivacyService
{
    protected MedicalDataMaskingStrategy $strategy;

    // Dynamically inject the appropriate strategy
    public function setStrategy(MedicalDataMaskingStrategy $strategy): self
    {
        $this->strategy = $strategy;
        return $this;
    }

    public function processRecord(ClinicalEncounter $encounter): array
    {
        return $this->strategy->formatRecord($encounter);
    }
}