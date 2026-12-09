<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PatientHealthContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PatientHealthContextController extends Controller
{
    public function __construct(private readonly PatientHealthContextService $contextService)
    {
    }

    public function getPatientHealthContext(Request $request, int $patientId): JsonResponse
    {
        $requestId = $this->requestId($request);
        $timestamp = now()->toIso8601String();
        $patient = User::query()->whereKey($patientId)->where('role', 'patient')->first();

        if (! $patient) {
            return $this->errorResponse('Patient not found.', $requestId, $timestamp, 404);
        }

        try {
            if (! $this->contextService->canDoctorAccessPatient($request->user(), $patient)) {
                return $this->errorResponse('You are not authorised to view this patient health context.', $requestId, $timestamp, 403);
            }

            return response()->json([
                'status' => 'SUCCESS',
                'requestId' => $requestId,
                'timestamp' => $timestamp,
                'data' => $this->contextService->build($patient),
            ]);
        } catch (Throwable $exception) {
            Log::error('Patient health context request failed.', [
                'request_id' => $requestId,
                'patient_id' => $patientId,
                'doctor_id' => $request->user()?->getKey(),
                'exception' => $exception,
            ]);

            return $this->errorResponse('Patient health context is temporarily unavailable.', $requestId, $timestamp, 500);
        }
    }

    public function show(Request $request, int $patientId): View|RedirectResponse
    {
        $patient = User::query()->whereKey($patientId)->where('role', 'patient')->firstOrFail();

        try {
            abort_unless($this->contextService->canDoctorAccessPatient($request->user(), $patient), 403);
            $context = $this->contextService->build($patient);

            return view('doctor.health-context', [
                'context' => $context,
                'error' => null,
            ]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Doctor health context page failed.', [
                'patient_id' => $patientId,
                'doctor_id' => $request->user()?->getKey(),
                'exception' => $exception,
            ]);

            return view('doctor.health-context', [
                'context' => null,
                'error' => 'Patient health context is temporarily unavailable.',
            ]);
        }
    }

    private function requestId(Request $request): string
    {
        $header = trim((string) $request->header('X-Request-ID', ''));

        return $header !== '' && strlen($header) <= 100
            ? $header
            : 'REQ-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6));
    }

    private function errorResponse(string $message, string $requestId, string $timestamp, int $status): JsonResponse
    {
        return response()->json([
            'status' => 'ERROR',
            'requestId' => $requestId,
            'timestamp' => $timestamp,
            'message' => $message,
            'data' => null,
        ], $status);
    }
}
