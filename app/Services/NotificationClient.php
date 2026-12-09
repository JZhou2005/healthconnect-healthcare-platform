<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationClient
{
    /**
     * Notify Member 4's notification endpoint when a prescription is issued.
     * A notification outage is logged but does not undo the prescription action.
     */
    public function notifyPrescriptionIssued(int $prescriptionId, int $patientId, string $medicationName): array
    {
        $requestId = 'REQ-'.date('YmdHis').'-'.random_int(1000, 9999);
        $url = config('services.notification.url');

        try {
            $response = Http::timeout(5)->post($url, [
                'requestId' => $requestId,
                'timestamp' => date('c'),
                'event' => 'PRESCRIPTION_ISSUED',
                'prescription_id' => $prescriptionId,
                'patient_id' => $patientId,
                'medication' => $medicationName,
            ]);

            return [
                'sent' => true,
                'requestId' => $requestId,
                'status' => $response->status(),
                'body' => $response->json(),
            ];
        } catch (\Throwable $exception) {
            Log::warning('NotificationClient: failed to reach notification service', [
                'requestId' => $requestId,
                'error' => $exception->getMessage(),
            ]);

            return ['sent' => false, 'requestId' => $requestId, 'status' => null, 'body' => null];
        }
    }
}
