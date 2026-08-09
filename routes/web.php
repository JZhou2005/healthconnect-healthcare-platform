<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SlotController;
use App\Http\Controllers\AppointmentBookingController;

// Redirect home URL directly to Patient Bookings
Route::get('/', function () {
    return redirect()->route('appointments.index');
});

// Doctor Slot Management Routes
Route::get('/slots', [SlotController::class, 'index'])->name('slots.index');
Route::post('/slots', [SlotController::class, 'store'])->name('slots.store');
Route::delete('/slots/{slot}', [SlotController::class, 'destroy'])->name('slots.destroy');

// Patient Search & Appointment Booking Routes
Route::get('/my-bookings', [AppointmentBookingController::class, 'index'])->name('appointments.index');
Route::get('/appointments/create', [AppointmentBookingController::class, 'create'])->name('appointments.create');
Route::post('/appointments/book', [AppointmentBookingController::class, 'store'])->name('appointments.store');
Route::patch('/appointments/{id}/cancel', [AppointmentBookingController::class, 'cancel'])->name('appointments.cancel');