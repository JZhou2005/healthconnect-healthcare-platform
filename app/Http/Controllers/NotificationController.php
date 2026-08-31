<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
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
