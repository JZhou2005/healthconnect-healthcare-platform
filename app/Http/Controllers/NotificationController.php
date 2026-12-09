<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use App\Models\User;
use App\Notifications\DashboardNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function receivePrescriptionEvent(Request $request)
    {
        $validated = $request->validate([
            'requestId' => ['required', 'string', 'max:100'],
            'timestamp' => ['required', 'string', 'max:100'],
            'event' => ['required', 'string', 'max:60'],
            'prescription_id' => ['required', 'integer'],
            'patient_id' => ['required', 'integer', 'exists:users,id'],
            'medication' => ['required', 'string', 'max:255'],
        ]);

        $patient = User::query()
            ->whereKey($validated['patient_id'])
            ->where('role', 'patient')
            ->firstOrFail();

        $patient->notify(new DashboardNotification(
            'Prescription Update',
            "Your prescription for {$validated['medication']} has been issued. Please check your clinical record for usage instructions.",
            'prescription_update',
        ));

        return response()->json([
            'requestId' => $validated['requestId'],
            'timestamp' => now()->toIso8601String(),
            'status' => 'RECEIVED',
            'message' => 'Prescription notification stored successfully.',
        ]);
    }

    public function index(Request $request): View
    {
        $query = SystemNotification::query()
            ->where('user_id', $request->user()->id);

        if (in_array($request->query('status'), ['read', 'unread'], true)) {
            $query->where('status', $request->query('status'));
        }

        $notifications = $query
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('notifications.index', compact('notifications'));
    }

    public function show(Request $request, SystemNotification $systemNotification): View
    {
        $this->ensureOwner($request, $systemNotification);
        $systemNotification->markAsRead();

        return view('notifications.show', compact('systemNotification'));
    }

    public function markAsRead(Request $request, SystemNotification $systemNotification): RedirectResponse
    {
        $this->ensureOwner($request, $systemNotification);

        $systemNotification->markAsRead();

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        SystemNotification::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'unread')
            ->update(['status' => 'read', 'read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Request $request, SystemNotification $systemNotification): RedirectResponse
    {
        $this->ensureOwner($request, $systemNotification);
        $systemNotification->delete();

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Notification deleted.');
    }

    private function ensureOwner(Request $request, SystemNotification $systemNotification): void
    {
        abort_unless($systemNotification->user_id === $request->user()->id, 403);
    }
}
