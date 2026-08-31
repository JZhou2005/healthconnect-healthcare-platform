<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ClinicalEncounterController;
use App\Http\Controllers\PrescriptionOrderController;

// Member 1 Controllers
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\PatientCheckInController;
use App\Http\Controllers\QueueDisplayController;
use App\Http\Controllers\AnalyticsController;

// Member 2 Controllers
use App\Http\Controllers\SlotController;
use App\Http\Controllers\AppointmentBookingController;
use App\Http\Controllers\Admin\AdminBookingAuditController;

Route::middleware(['auth'])->group(function () {
    Route::get('/appointments/{id}/reschedule', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
    Route::patch('/appointments/{id}/reschedule', [AppointmentController::class, 'updateReschedule'])->name('appointments.updateReschedule');
});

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


/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::put('/slots/{slot}', [SlotController::class, 'update'])->name('slots.update');

// Root URL redirects directly to Login
Route::get('/', function () {
    return redirect()->route('login');
});

// Member 1: Live Public Display Board (No Authentication Required)
Route::get('/queue-board', [QueueDisplayController::class, 'index'])->name('queue.display');
Route::get('/queue-board/data', [QueueDisplayController::class, 'getLiveData'])->name('queue.display.data');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {

    // Smart Redirect for '/dashboard' based on user role
    Route::get('/dashboard', function () {
        return redirect()->route(auth()->user()->getDashboardRouteName());
    })->name('dashboard');

    // Profile Routes (Laravel Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Member 1: Clinic Analytics Dashboard
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // Shared JSON Calendar Feed (Accessible by Patients, Doctors, and Admins)
    Route::get('/api/calendar-events', [AdminBookingAuditController::class, 'calendarEvents'])->name('api.calendar.events');

    /*
    |--------------------------------------------------------------------------
    | Doctor-Only Routes (Role: doctor)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:doctor'])->group(function () {
        // Member 1: Doctor Queue Management Console
        Route::get('/doctor/dashboard', [DoctorController::class, 'dashboard'])->name('doctor.dashboard');
        Route::post('/doctor/toggle-availability', [DoctorController::class, 'toggleAvailability'])->name('doctor.toggle-availability');
        Route::post('/doctor/queue/call-next', [DoctorController::class, 'callNext'])->name('doctor.queue.callNext');
        Route::post('/doctor/queue/{queue}/complete', [DoctorController::class, 'complete'])->name('doctor.queue.complete');
        Route::post('/doctor/queue/{queue}/skip', [DoctorController::class, 'skip'])->name('doctor.queue.skip');
        Route::post('/doctor/queue/{queue}/push-back', [DoctorController::class, 'pushBack'])->name('doctor.queue.pushBack');
        Route::post('/doctor/queue/{queue}/notes', [DoctorController::class, 'saveNotes'])->name('doctor.queue.saveNotes');
        Route::post('/doctor/queue/{queue}/status', [DoctorController::class, 'updateStatus'])->name('doctor.queue.status');
        Route::post('/doctor/queue/{queue}/transfer', [DoctorController::class, 'transfer'])->name('doctor.queue.transfer');

        // Member 2: Doctor Provider Slot Management (Restricted to Doctors)
        Route::resource('slots', SlotController::class)->only(['index', 'store', 'destroy']);
    });

    /*
    |--------------------------------------------------------------------------
    | Patient-Only Routes (Role: patient)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:patient'])->group(function () {
        // Member 1: Patient Dashboard & Walk-In Queue Entry
        Route::get('/patient/dashboard', [AppointmentController::class, 'index'])->name('patient.dashboard');
        Route::post('/patient/appointments', [AppointmentController::class, 'store'])->name('patient.appointments.store');

        // Member 1: Patient Digital Check-In Engine
        Route::get('/patient/checkin', [PatientCheckInController::class, 'index'])->name('patient.checkin.index');
        Route::post('/patient/checkin/{appointment}', [PatientCheckInController::class, 'checkIn'])->name('patient.checkin.process');

        // Member 2: Advance Slot Booking & Management
        Route::get('/my-bookings', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::get('/appointments/create', [AppointmentBookingController::class, 'create'])->name('appointments.create');
        Route::post('/appointments/store', [AppointmentBookingController::class, 'store'])->name('appointments.store');
        Route::post('/appointments/book', [AppointmentBookingController::class, 'store']);
        Route::post('/appointments/{id}/cancel', [AppointmentBookingController::class, 'cancel'])->name('appointments.cancel');
        Route::patch('/appointments/{id}/cancel', [AppointmentBookingController::class, 'cancel']);
    });

    /*
    |--------------------------------------------------------------------------
    | Admin-Only Routes (Role: admin)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:admin'])->group(function () {
        // Member 2: Admin Global Booking Audit Log
        Route::get('/admin/bookings/audit', [AdminBookingAuditController::class, 'index'])->name('admin.bookings.audit');
        Route::patch('/admin/bookings/{id}/status', [AdminBookingAuditController::class, 'updateStatus'])->name('admin.bookings.updateStatus');
    });

});

require __DIR__.'/auth.php';