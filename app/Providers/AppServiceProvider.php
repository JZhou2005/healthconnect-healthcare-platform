<?php

namespace App\Providers;

use App\Models\HealthcarePackage;
use App\Models\HealthTarget;
use App\Models\PatientWellnessLog;
use App\Models\UserPackage;
use App\Observers\HealthcarePackageObserver;
use App\Observers\HealthTargetObserver;
use App\Observers\PatientWellnessLogObserver;
use App\Observers\UserPackageObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        HealthcarePackage::observe(HealthcarePackageObserver::class);
        HealthTarget::observe(HealthTargetObserver::class);
        PatientWellnessLog::observe(PatientWellnessLogObserver::class);
        UserPackage::observe(UserPackageObserver::class);
    }
}
