<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\HealthcarePackageController as AdminHealthcarePackageController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\HealthcarePackageController;
use App\Http\Controllers\HealthTargetController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientWellnessLogController;
use App\Http\Controllers\PatientCheckInController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueDisplayController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Authenticated Routes
Route::middleware(['auth', 'verified'])->group(function () {

    // 🔄 Smart Redirect for '/dashboard'
    Route::get('/dashboard', function () {
        return redirect()->route(auth()->user()->getDashboardRouteName());
    })->name('dashboard');

    // 👤 Profile Routes (Required by Breeze Navigation)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notifications shared by patients, doctors, and administrators.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/notifications/{systemNotification}', [NotificationController::class, 'show'])->name('notifications.show');
    Route::patch('/notifications/{systemNotification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::delete('/notifications/{systemNotification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // 🏥 Patient Portal
    Route::middleware(['role:patient'])->prefix('patient')->name('patient.')->group(function () {
        Route::get('/dashboard', [AppointmentController::class, 'index'])->name('dashboard');

        // Booking Routes
        Route::get('/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');

        // 📲 Patient Check-In Engine Routes
        Route::get('/checkin', [PatientCheckInController::class, 'index'])->name('checkin.index');
        Route::post('/checkin/{appointment}', [PatientCheckInController::class, 'checkIn'])->name('checkin.process');

        // Healthcare package catalogue and registration.
        Route::get('/packages', [HealthcarePackageController::class, 'index'])->name('packages.index');
        Route::get('/packages/{healthcarePackage}', [HealthcarePackageController::class, 'show'])->name('packages.show');
        Route::post('/packages/{healthcarePackage}/register', [HealthcarePackageController::class, 'register'])->name('packages.register');

        // Personal wellness tracking. These records are separate from medical records.
        Route::resource('wellness', PatientWellnessLogController::class)
            ->parameters(['wellness' => 'patientWellnessLog'])
            ->except(['show']);

        Route::patch('/targets/{healthTarget}/cancel', [HealthTargetController::class, 'cancel'])->name('targets.cancel');
        Route::resource('targets', HealthTargetController::class)
            ->parameters(['targets' => 'healthTarget'])
            ->except(['destroy']);
    });

    // 👨‍⚕️ Doctor Portal
    Route::middleware(['role:doctor'])->prefix('doctor')->name('doctor.')->group(function () {
        Route::get('/dashboard', [DoctorController::class, 'dashboard'])->name('dashboard');
        Route::post('/queue/call-next', [DoctorController::class, 'callNext'])->name('queue.callNext');
        Route::post('/queue/{queue}/complete', [DoctorController::class, 'complete'])->name('queue.complete');
        Route::post('/queue/{queue}/skip', [DoctorController::class, 'skip'])->name('queue.skip');

        // Doctor availability toggle route
        Route::post('/toggle-availability', [DoctorController::class, 'toggleAvailability'])->name('toggle-availability');

        // ⏳ Queue Delay & Pushback Management Routes
        Route::post('/queue/{queue}/push-back', [DoctorController::class, 'pushBack'])->name('queue.pushBack');
        Route::post('/queue/{queue}/status', [DoctorController::class, 'updateStatus'])->name('queue.status');

        // 🔁 Ticket Transfer & Consultation Notes Routes
        Route::post('/queue/{queue}/transfer', [DoctorController::class, 'transfer'])->name('queue.transfer');
        Route::post('/queue/{queue}/notes', [DoctorController::class, 'saveNotes'])->name('queue.saveNotes');
    });

    // 📊 Clinic Analytics Dashboard
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // Administrator package and announcement management.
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

// 📺 Public Clinic Display Board (No Auth Required)
Route::get('/queue-board', [QueueDisplayController::class, 'index'])->name('queue.display');
Route::get('/queue-board/data', [QueueDisplayController::class, 'getLiveData'])->name('queue.display.data');

require __DIR__.'/auth.php';
