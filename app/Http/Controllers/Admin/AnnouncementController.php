<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\DashboardNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function create(): View
    {
        return view('admin.announcements.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:200'],
            'audience' => ['required', Rule::in(['all', 'patient', 'doctor', 'administrator'])],
        ]);

        $query = User::query();

        if ($validated['audience'] === 'administrator') {
            $query->whereIn('role', ['administrator', 'admin']);
        } elseif ($validated['audience'] !== 'all') {
            $query->where('role', $validated['audience']);
        }

        $sent = 0;
        $query->chunkById(100, function ($users) use ($validated, &$sent) {
            Notification::send($users, new DashboardNotification(
                $validated['title'],
                $validated['message'],
                'system_announcement',
            ));
            $sent += $users->count();
        });

        return redirect()
            ->route('admin.announcements.create')
            ->with('success', "Announcement sent to {$sent} user(s).");
    }
}
