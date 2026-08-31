<?php

use Illuminate\Support\Facades\Route;

// All Member Controllers (Deduplicated Imports)
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AppointmentBookingController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ClinicalEncounterController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\HealthcarePackageController;
use App\Http\Controllers\HealthTargetController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientCheckInController;
use App\Http\Controllers\PatientWellnessLogController;
use App\Http\Controllers\PrescriptionOrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueDisplayController;
use App\Http\Controllers\SlotController;

// Admin Controllers
use App\Http\Controllers\Admin\AdminBookingAuditController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\HealthcarePackageController as AdminHealthcarePackageController;

/*
|--------------------------------------------------------------------------
| Public & Unauthenticated Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Slot Updates & Live Display
Route::put('/slots/{slot}', [SlotController::class, 'update'])->name('slots.update');
Route::get('/queue-board', [QueueDisplayController::class, 'index'])->name('queue.display');
Route::get('/queue-board/data', [QueueDisplayController::class, 'getLiveData'])->name('queue.display.data');

// Member 3 EHR & Web Services
Route::resource('encounters', ClinicalEncounterController::class);
Route::resource('prescriptions', PrescriptionOrderController::class);
Route::patch('/prescriptions/{id}/status', [PrescriptionOrderController::class, 'updateStatus'])->name('prescriptions.updateStatus');
Route::post('/api/v1/prescriptions/{id}/issue', [PrescriptionOrderController::class, 'issueApi']);
Route::get('/patient/ehr', [ClinicalEncounterController::class, 'patientEhrIndex'])->name('ehr.index');
Route::get('/admin/audit-logs', [ClinicalEncounterController::class, 'adminAuditIndex'])->name('audit.index');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    // Appointment Rescheduling
    Route::get('/appointments/{id}/reschedule', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
    Route::patch('/appointments/{id}/reschedule', [AppointmentController::class, 'updateReschedule'])->name('appointments.updateReschedule');
});

Route::middleware(['auth', 'verified'])->group(function () {

    // Smart Redirect for Dashboard
    Route::get('/dashboard', function () {
        return redirect()->route(auth()->user()->getDashboardRouteName());
    })->name('dashboard');

    // Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Shared Analytics & Calendar Events
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/api/calendar-events', [AdminBookingAuditController::class, 'calendarEvents'])->name('api.calendar.events');

    // System Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/notifications/{systemNotification}', [NotificationController::class, 'show'])->name('notifications.show');
    Route::patch('/notifications/{systemNotification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::delete('/notifications/{systemNotification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    /*
    |--------------------------------------------------------------------------
    | Doctor-Only Routes (Role: doctor)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:doctor'])->group(function () {
        Route::get('/doctor/dashboard', [DoctorController::class, 'dashboard'])->name('doctor.dashboard');
        Route::post('/doctor/toggle-availability', [DoctorController::class, 'toggleAvailability'])->name('doctor.toggle-availability');
        Route::post('/doctor/queue/call-next', [DoctorController::class, 'callNext'])->name('doctor.queue.callNext');
        Route::post('/doctor/queue/{queue}/complete', [DoctorController::class, 'complete'])->name('doctor.queue.complete');
        Route::post('/doctor/queue/{queue}/skip', [DoctorController::class, 'skip'])->name('doctor.queue.skip');
        Route::post('/doctor/queue/{queue}/push-back', [DoctorController::class, 'pushBack'])->name('doctor.queue.pushBack');
        Route::post('/doctor/queue/{queue}/notes', [DoctorController::class, 'saveNotes'])->name('doctor.queue.saveNotes');
        Route::post('/doctor/queue/{queue}/status', [DoctorController::class, 'updateStatus'])->name('doctor.queue.status');
        Route::post('/doctor/queue/{queue}/transfer', [DoctorController::class, 'transfer'])->name('doctor.queue.transfer');

        Route::resource('slots', SlotController::class)->only(['index', 'store', 'destroy']);
    });

    // Doctor Portal Prefix Group
    Route::middleware(['role:doctor'])->prefix('doctor')->name('doctor.')->group(function () {
        Route::get('/dashboard', [DoctorController::class, 'dashboard'])->name('dashboard');
        Route::post('/queue/call-next', [DoctorController::class, 'callNext'])->name('queue.callNext');
        Route::post('/queue/{queue}/complete', [DoctorController::class, 'complete'])->name('queue.complete');
        Route::post('/queue/{queue}/skip', [DoctorController::class, 'skip'])->name('queue.skip');
        Route::post('/toggle-availability', [DoctorController::class, 'toggleAvailability'])->name('toggle-availability');
        Route::post('/queue/{queue}/push-back', [DoctorController::class, 'pushBack'])->name('queue.pushBack');
        Route::post('/queue/{queue}/status', [DoctorController::class, 'updateStatus'])->name('queue.status');
        Route::post('/queue/{queue}/transfer', [DoctorController::class, 'transfer'])->name('queue.transfer');
        Route::post('/queue/{queue}/notes', [DoctorController::class, 'saveNotes'])->name('queue.saveNotes');
    });

    /*
    |--------------------------------------------------------------------------
    | Patient-Only Routes (Role: patient)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:patient'])->group(function () {
        Route::get('/patient/dashboard', [AppointmentController::class, 'index'])->name('patient.dashboard');
        Route::post('/patient/appointments', [AppointmentController::class, 'store'])->name('patient.appointments.store');

        Route::get('/patient/checkin', [PatientCheckInController::class, 'index'])->name('patient.checkin.index');
        Route::post('/patient/checkin/{appointment}', [PatientCheckInController::class, 'checkIn'])->name('patient.checkin.process');

        Route::get('/my-bookings', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::get('/appointments/create', [AppointmentBookingController::class, 'create'])->name('appointments.create');
        Route::post('/appointments/store', [AppointmentBookingController::class, 'store'])->name('appointments.store');
        Route::post('/appointments/book', [AppointmentBookingController::class, 'store']);
        Route::post('/appointments/{id}/cancel', [AppointmentBookingController::class, 'cancel'])->name('appointments.cancel');
        Route::patch('/appointments/{id}/cancel', [AppointmentBookingController::class, 'cancel']);
    });

    // Patient Portal Prefix Group
    Route::middleware(['role:patient'])->prefix('patient')->name('patient.')->group(function () {
        Route::get('/dashboard', [AppointmentController::class, 'index'])->name('dashboard');
        Route::get('/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');

        Route::get('/checkin', [PatientCheckInController::class, 'index'])->name('checkin.index');
        Route::post('/checkin/{appointment}', [PatientCheckInController::class, 'checkIn'])->name('checkin.process');

        Route::get('/packages', [HealthcarePackageController::class, 'index'])->name('packages.index');
        Route::get('/packages/{healthcarePackage}', [HealthcarePackageController::class, 'show'])->name('packages.show');
        Route::post('/packages/{healthcarePackage}/register', [HealthcarePackageController::class, 'register'])->name('packages.register');

        Route::resource('wellness', PatientWellnessLogController::class)
            ->parameters(['wellness' => 'patientWellnessLog'])
            ->except(['show']);

        Route::patch('/targets/{healthTarget}/cancel', [HealthTargetController::class, 'cancel'])->name('targets.cancel');
        Route::resource('targets', HealthTargetController::class)
            ->parameters(['targets' => 'healthTarget'])
            ->except(['destroy']);
    });

    /*
    |--------------------------------------------------------------------------
    | Admin-Only Routes (Role: admin, administrator)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/admin/bookings/audit', [AdminBookingAuditController::class, 'index'])->name('admin.bookings.audit');
        Route::patch('/admin/bookings/{id}/status', [AdminBookingAuditController::class, 'updateStatus'])->name('admin.bookings.updateStatus');
    });

    // Admin Portal Prefix Group
    Route::middleware(['role:administrator,admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::resource('packages', AdminHealthcarePackageController::class)
            ->parameters(['packages' => 'healthcarePackage'])
            ->except(['show', 'destroy']);
        Route::patch('/packages/{healthcarePackage}/deactivate', [AdminHealthcarePackageController::class, 'deactivate'])
            ->name('packages.deactivate');
        Route::get('/announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    });

});

require __DIR__.'/auth.php';