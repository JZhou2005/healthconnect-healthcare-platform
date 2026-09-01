<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\QueueDisplayController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\PatientCheckInController;
use Illuminate\Support\Facades\Auth;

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

    // 🏥 Patient Portal
    Route::middleware(['role:patient'])->prefix('patient')->name('patient.')->group(function () {
        Route::get('/dashboard', [PatientCheckInController::class, 'dashboard'])->name('dashboard');

        // Booking Routes
       
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');

        // Store Direct Queue Ticket Route
        Route::post('/queue/store', [PatientCheckInController::class, 'storeDirectTicket'])->name('queue.store');

        // 📲 Patient Check-In Engine Routes
        Route::get('/checkin', [PatientCheckInController::class, 'index'])->name('checkin.index');
        Route::post('/checkin/{appointment}', [PatientCheckInController::class, 'checkIn'])->name('checkin.process');
    });

    // 👨‍⚕️ Doctor Portal & Queue Management
    Route::middleware(['role:doctor'])->prefix('doctor')->name('doctor.')->group(function () {
        Route::get('/dashboard', [DoctorController::class, 'dashboard'])->name('dashboard');
        
        // Availability Toggle
        Route::post('/toggle-availability', [DoctorController::class, 'toggleAvailability'])->name('toggle-availability');

        // Call Next Ticket
        Route::post('/call-next', [DoctorController::class, 'callNext'])->name('callNext');
        Route::post('/queue/call-next', [DoctorController::class, 'callNext'])->name('queue.callNext');

        // Queue Actions (Supports all camelCase, dash-case, and sub-prefix route name variants)
        Route::prefix('queue/{queue}')->group(function () {
            // Push Back / Delay
            Route::post('/push-back', [DoctorController::class, 'pushBack'])->name('push-back');
            Route::post('/push-back-alt', [DoctorController::class, 'pushBack'])->name('pushBack');
            Route::post('/push-back-alt2', [DoctorController::class, 'pushBack'])->name('queue.pushBack');

            // Complete
            Route::post('/complete', [DoctorController::class, 'complete'])->name('complete');
            Route::post('/complete-alt', [DoctorController::class, 'complete'])->name('queue.complete');

            // Skip
            Route::post('/skip', [DoctorController::class, 'skip'])->name('skip');
            Route::post('/skip-alt', [DoctorController::class, 'skip'])->name('queue.skip');

            // Re-call
            Route::post('/re-call', [DoctorController::class, 'reCall'])->name('re-call');
            Route::post('/re-call-alt', [DoctorController::class, 'reCall'])->name('reCall');
            Route::post('/re-call-alt2', [DoctorController::class, 'reCall'])->name('queue.reCall');

            // Status Update
            Route::post('/update-status', [DoctorController::class, 'updateStatus'])->name('update-status');
            Route::post('/status', [DoctorController::class, 'updateStatus'])->name('updateStatus');
            Route::post('/status-alt', [DoctorController::class, 'updateStatus'])->name('queue.status');

            // Transfer
            Route::post('/transfer', [DoctorController::class, 'transfer'])->name('transfer');
            Route::post('/transfer-alt', [DoctorController::class, 'transfer'])->name('queue.transfer');

            // Consultation Notes
            Route::post('/save-notes', [DoctorController::class, 'saveNotes'])->name('save-notes');
            Route::post('/notes', [DoctorController::class, 'saveNotes'])->name('saveNotes');
            Route::post('/notes-alt', [DoctorController::class, 'saveNotes'])->name('queue.saveNotes');
        });
    });

    // 📊 Clinic Analytics Dashboard
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

});

// 📺 Public Clinic Display Board (No Auth Required)
Route::get('/queue-board', [QueueDisplayController::class, 'index'])->name('queue.display');
Route::get('/queue-board/data', [QueueDisplayController::class, 'getLiveData'])->name('queue.display.data');

Route::get('/audit-logs', function () {
    // Restrict access strictly to doctors
    if (Auth::user()->role !== 'doctor') {
        abort(403, 'Unauthorized access.');
    }

    $logs = \App\Models\UserAuditLog::with('user')
        ->latest()
        ->paginate(15);

    return view('audit-logs.index', compact('logs'));
})->middleware(['auth'])->name('audit.logs');

Route::middleware(['auth', 'verified', 'role:staff'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/queue', [App\Http\Controllers\StaffQueueController::class, 'index'])->name('queue.dashboard');
    Route::post('/queue/{queue}/arrive', [App\Http\Controllers\StaffQueueController::class, 'markArrived'])->name('queue.markArrived');
});

require __DIR__.'/auth.php';