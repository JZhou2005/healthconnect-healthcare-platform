<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// All Member Controllers
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AppointmentBookingController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ClinicalEncounterController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\HealthcarePackageController;
use App\Http\Controllers\HealthTargetController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientCheckInController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientWellnessLogController;
use App\Http\Controllers\PrescriptionOrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueDisplayController;
use App\Http\Controllers\SlotController;
use App\Http\Controllers\staffQueueController;

// Admin Controllers
use App\Http\Controllers\Admin\AdminBookingAuditController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\HealthcarePackageController as AdminHealthcarePackageController;

// Models
use App\Models\ClinicalEncounter;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Public & Unauthenticated Routes
|--------------------------------------------------------------------------
*/

// Landing page prompting Login/Register
Route::get('/', function () {
    return view('welcome');
});

// Public Live Queue Board & Slot Updates
Route::put('/slots/{slot}', [SlotController::class, 'update'])->name('slots.update');
Route::get('/queue-board', [QueueDisplayController::class, 'index'])->name('queue.display');
Route::get('/queue-board/data', [QueueDisplayController::class, 'getLiveData'])->name('queue.display.data');

// API Routes
Route::post('/api/v1/prescriptions/{id}/issue', [PrescriptionOrderController::class, 'issueApi']);

Route::get('/api/v1/patients/{patient}/health-context', function (User $patient) {
    // Retrieve latest encounter record if it exists
    $latestEncounter = ClinicalEncounter::where('patient_id', $patient->id)
        ->latest('created_at')
        ->first();

    return response()->json([
        'patient_id'       => $patient->id,
        'name'             => $patient->name,
        'recent_vitals'    => $latestEncounter?->vitals ?? 'No prior vitals recorded',
        'latest_diagnosis' => $latestEncounter?->diagnosis ?? 'N/A',
        'medical_history'  => 'No significant history recorded',
        'allergies'        => 'None reported',
    ]);
})->middleware(['auth'])->name('api.v1.patients.health-context');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    // Patient Profile View
    Route::get('/patients/{id}', [PatientController::class, 'show'])->name('patients.show');

    // Appointment Rescheduling
    Route::get('/appointments/{id}/reschedule', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
    Route::patch('/appointments/{id}/reschedule', [AppointmentController::class, 'updateReschedule'])->name('appointments.updateReschedule');

    // Clinical Encounters & Prescriptions (Accessible by Doctor, Admin, Administrator & Staff)
    Route::middleware(['role:doctor,admin,administrator,staff'])->group(function () {
        Route::get('/encounters/create', [ClinicalEncounterController::class, 'create'])->name('encounters.create');
        Route::resource('encounters', ClinicalEncounterController::class);
    });

    Route::resource('prescriptions', PrescriptionOrderController::class);
    Route::patch('/prescriptions/{id}/status', [PrescriptionOrderController::class, 'updateStatus'])->name('prescriptions.updateStatus');
    
    // Electronic Health Record (EHR) Portal Routes
    Route::get('/patient/ehr', [ClinicalEncounterController::class, 'patientEhrIndex'])->name('ehr.index');
    Route::get('/patient/health-records', [ClinicalEncounterController::class, 'patientEhrIndex'])->name('health-records.index');
    Route::get('/admin/audit-logs', [ClinicalEncounterController::class, 'adminAuditIndex'])->name('audit.index');

    // Custom Doctor Audit Log View
    Route::get('/audit-logs', function () {
        if (!in_array(Auth::user()->role, ['doctor', 'admin', 'administrator'])) {
            abort(403, 'Unauthorized access.');
        }

        $logs = \App\Models\UserAuditLog::with('user')
            ->latest()
            ->paginate(15);

        return view('audit-logs.index', compact('logs'));
    })->name('audit.logs');
});

Route::middleware(['auth'])->group(function () {

    // Smart Redirect Dashboard (Requires Email Verification)
    Route::get('/dashboard', function () {
        return redirect()->route(auth()->user()->getDashboardRouteName());
    })->middleware('verified')->name('dashboard');

    // Profile Management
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
    Route::middleware(['role:doctor'])->prefix('doctor')->name('doctor.')->group(function () {
        Route::get('/dashboard', [DoctorController::class, 'dashboard'])->name('dashboard');
        Route::post('/toggle-availability', [DoctorController::class, 'toggleAvailability'])->name('toggle-availability');

        // Queue Call Actions
        Route::post('/call-next', [DoctorController::class, 'callNext'])->name('callNext');
        Route::post('/queue/call-next', [DoctorController::class, 'callNext'])->name('queue.callNext');

        // Queue Action Sub-routes
        Route::prefix('queue/{queue}')->group(function () {
            Route::post('/push-back', [DoctorController::class, 'pushBack'])->name('push-back');
            Route::post('/push-back-alt', [DoctorController::class, 'pushBack'])->name('pushBack');
            Route::post('/push-back-alt2', [DoctorController::class, 'pushBack'])->name('queue.pushBack');

            Route::post('/complete', [DoctorController::class, 'complete'])->name('complete');
            Route::post('/complete-alt', [DoctorController::class, 'complete'])->name('queue.complete');

            Route::post('/skip', [DoctorController::class, 'skip'])->name('skip');
            Route::post('/skip-alt', [DoctorController::class, 'skip'])->name('queue.skip');

            Route::post('/re-call', [DoctorController::class, 'reCall'])->name('re-call');
            Route::post('/re-call-alt', [DoctorController::class, 'reCall'])->name('reCall');
            Route::post('/re-call-alt2', [DoctorController::class, 'reCall'])->name('queue.reCall');

            Route::post('/update-status', [DoctorController::class, 'updateStatus'])->name('update-status');
            Route::post('/status', [DoctorController::class, 'updateStatus'])->name('updateStatus');
            Route::post('/status-alt', [DoctorController::class, 'updateStatus'])->name('queue.status');

            Route::post('/transfer', [DoctorController::class, 'transfer'])->name('transfer');
            Route::post('/transfer-alt', [DoctorController::class, 'transfer'])->name('queue.transfer');

            Route::post('/save-notes', [DoctorController::class, 'saveNotes'])->name('save-notes');
            Route::post('/notes', [DoctorController::class, 'saveNotes'])->name('saveNotes');
            Route::post('/notes-alt', [DoctorController::class, 'saveNotes'])->name('queue.saveNotes');
        });

        // Doctor Clinical Encounters & Slots
        Route::get('/encounters/create', [ClinicalEncounterController::class, 'create'])->name('encounters.create');
        Route::resource('encounters', ClinicalEncounterController::class);
        Route::resource('slots', SlotController::class)->only(['index', 'store', 'destroy']);
    });

    // Doctor Direct Legacy Aliases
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

    /*
    |--------------------------------------------------------------------------
    | Patient-Only Routes (Role: patient)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:patient', 'verified'])->prefix('patient')->name('patient.')->group(function () {
        Route::get('/dashboard', [AppointmentController::class, 'index'])->name('dashboard');
        Route::get('/ehr', [ClinicalEncounterController::class, 'patientEhrIndex'])->name('ehr');
        Route::get('/health-records', [ClinicalEncounterController::class, 'patientEhrIndex'])->name('health-records.index');
        Route::get('/records', [ClinicalEncounterController::class, 'patientEhrIndex'])->name('records.index');
        Route::get('/records/{encounter}', [ClinicalEncounterController::class, 'show'])->name('records.show');
        Route::get('/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');

        Route::post('/queue/store', [PatientCheckInController::class, 'storeDirectTicket'])->name('queue.store');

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

    // Standalone Patient Aliases
    Route::middleware(['role:patient', 'verified'])->group(function () {
        Route::get('/patient/dashboard', [AppointmentController::class, 'index'])->name('patient.dashboard');
        Route::get('/patient/ehr', [ClinicalEncounterController::class, 'patientEhrIndex'])->name('patient.ehr');
        Route::get('/patient/records', [ClinicalEncounterController::class, 'patientEhrIndex'])->name('patient.records.index');
        Route::post('/patient/appointments', [AppointmentController::class, 'store'])->name('patient.appointments.store');
        Route::get('/patient/checkin', [PatientCheckInController::class, 'index'])->name('patient.checkin.index');
        Route::post('/patient/checkin/{appointment}', [PatientCheckInController::class, 'checkIn'])->name('patient.checkin.process');

        Route::get('/my-bookings', [AppointmentBookingController::class, 'index'])->name('appointments.index');
        Route::get('/appointments/create', [AppointmentBookingController::class, 'create'])->name('appointments.create');
        Route::post('/appointments/store', [AppointmentBookingController::class, 'store'])->name('appointments.store');
        Route::post('/appointments/book', [AppointmentBookingController::class, 'store']);
        Route::post('/appointments/{id}/cancel', [AppointmentBookingController::class, 'cancel'])->name('appointments.cancel');
        Route::patch('/appointments/{id}/cancel', [AppointmentBookingController::class, 'cancel']);
    });

    /*
    |--------------------------------------------------------------------------
    | Staff & Admin Shared Queue Routes (Role: staff, admin, administrator)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:staff,admin,administrator'])->prefix('staff')->name('staff.')->group(function () {
        Route::get('/queue', [staffQueueController::class, 'index'])->name('queue.dashboard');
        Route::match(['post', 'patch'], '/queue/{queue}/arrive', [staffQueueController::class, 'markArrived'])->name('queue.markArrived');
        Route::match(['post', 'patch'], '/queue/{queue}/mark-arrived', [staffQueueController::class, 'markArrived'])->name('queue.mark-arrived');
    });
    Route::post('/patient/queue/{queue}/arrived', [PatientCheckInController::class, 'markArrived'])
    ->name('patient.queue.arrived');

    /*
    |--------------------------------------------------------------------------
    | Admin-Only Routes (Role: admin, administrator)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:administrator,admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        
        // Admin Booking Audit & Schedule Tracking
        Route::get('/bookings/audit', [AdminBookingAuditController::class, 'index'])->name('bookings.audit');
        Route::patch('/bookings/{id}/status', [AdminBookingAuditController::class, 'updateStatus'])->name('bookings.updateStatus');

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