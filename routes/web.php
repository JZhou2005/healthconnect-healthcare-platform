<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\QueueDisplayController;
use App\Http\Controllers\AnalyticsController;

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
        // FIXED: Calls AppointmentController@index to pass $availableDoctors & $activeTicket
        Route::get('/dashboard', [AppointmentController::class, 'index'])->name('dashboard');

        // Booking Routes
        Route::get('/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    });

    // 👨‍⚕️ Doctor Portal
    Route::middleware(['role:doctor'])->prefix('doctor')->name('doctor.')->group(function () {
        Route::get('/dashboard', [DoctorController::class, 'dashboard'])->name('dashboard');
        Route::post('/queue/call-next', [DoctorController::class, 'callNext'])->name('queue.callNext');
        Route::post('/queue/{queue}/complete', [DoctorController::class, 'complete'])->name('queue.complete');
        Route::post('/queue/{queue}/skip', [DoctorController::class, 'skip'])->name('queue.skip');
        
        // Doctor availability toggle route (named: doctor.toggle-availability)
        Route::post('/toggle-availability', [DoctorController::class, 'toggleAvailability'])->name('toggle-availability');
    });

    // 📊 Clinic Analytics Dashboard
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

});

// 📺 Public Clinic Display Board (No Auth Required)
Route::get('/queue-board', [QueueDisplayController::class, 'index'])->name('queue.display');
Route::get('/queue-board/data', [QueueDisplayController::class, 'getLiveData'])->name('queue.display.data');

require __DIR__.'/auth.php';