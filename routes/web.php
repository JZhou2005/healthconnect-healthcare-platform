<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClinicalEncounterController;
use App\Http\Controllers\PrescriptionOrderController;

// Extra custom actions for Prescriptions
Route::patch('/prescriptions/{id}/status', [PrescriptionOrderController::class, 'updateStatus'])->name('prescriptions.updateStatus');

// Web Service API Endpoint exposed for Member 4 Notification integration
Route::post('/api/v1/prescriptions/{id}/issue', [PrescriptionOrderController::class, 'issueApi']);

// Member 3 Module Routes
Route::resource('encounters', ClinicalEncounterController::class);
Route::resource('prescriptions', PrescriptionOrderController::class);

// Member 3 Extra Views (EHR Portal & Audit Log)
Route::get('/patient/ehr', [ClinicalEncounterController::class, 'patientEhrIndex'])->name('ehr.index');
Route::get('/admin/audit-logs', [ClinicalEncounterController::class, 'adminAuditIndex'])->name('audit.index');

Route::get('/', function () {
    return view('welcome');
});
