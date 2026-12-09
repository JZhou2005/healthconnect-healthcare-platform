<?php

use App\Http\Controllers\Api\QueueStatusController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SlotAvailabilityController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Web Service Technologies (CLO2): Queue Status Lookup Service.
| Exposes ticket status as JSON with a standard envelope
| (status, requestId, timestamp) so external systems/modules
| can query where a ticket currently stands without needing
| database access or a logged-in session.
|
*/

Route::get('/queue/status/{ticket_number}', [QueueStatusController::class, 'show']);
Route::get('/v1/slots/available', [SlotAvailabilityController::class, 'index']);