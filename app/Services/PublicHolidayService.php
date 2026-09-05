<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Consumes the free, keyless Malaysia Public Holiday API
 * (https://malaysia-holiday.dydxsoft.my) — a real external web
 * service purpose-built for Malaysian federal & state holidays.
 *
 * Web Service Technologies (CLO2) - Consumption:
 * getNextPublicHoliday() is called from the patient dashboard to
 * show the clinic's next public holiday, demonstrating this module
 * consuming an external web service.
 *
 * Fails safe: if the external service is unreachable or slow,
 * methods return null rather than breaking the page.
 */
class PublicHolidayService
{
    /**
     * Returns the next upcoming public holiday (today or later) as
     * ['date' => 'YYYY-MM-DD', 'name' => '...'] or null if the
     * service is unreachable or no more holidays remain this year.
     */
    public function getNextPublicHoliday(): ?array
    {
        try {
            $year = now()->year;

            $response = Http::timeout(5)
                ->get('https://malaysia-holiday.dydxsoft.my/api/v1/holidays', [
                    'year' => $year,
                ]);

            if (!$response->successful()) {
                Log::warning('PublicHolidayService: non-success response from holiday API.', [
                    'status' => $response->status(),
                ]);
                return null;
            }

            $today = Carbon::today()->toDateString();

            $upcoming = collect($response->json('data') ?? [])
                ->filter(fn ($holiday) => ($holiday['date'] ?? null) >= $today)
                ->sortBy('date')
                ->first();

            if (!$upcoming) {
                return null;
            }

            return [
                'date' => $upcoming['date'],
                'name' => $upcoming['name'] ?? 'Public Holiday',
            ];
        } catch (\Exception $e) {
            Log::warning('PublicHolidayService: failed to reach holiday API. ' . $e->getMessage());
            return null;
        }
    }
}