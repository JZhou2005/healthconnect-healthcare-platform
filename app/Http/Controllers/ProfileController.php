<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request): RedirectResponse
{
    $user = $request->user();

    $rules = [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
    ];

    $fieldsToSave = ['name', 'email'];

    if ($user->role === 'doctor') {
        $rules = array_merge($rules, [
            'room_number'         => ['nullable', 'string', 'max:255'],
            'specialization'      => ['nullable', 'string', 'max:255'],
            'max_daily_patients'  => ['nullable', 'integer', 'min:1'],
        ]);
        $fieldsToSave = array_merge($fieldsToSave, ['room_number', 'specialization', 'max_daily_patients']);
    }

    if ($user->role === 'patient') {
        $rules = array_merge($rules, [
            'ic_number'          => ['nullable', 'string', 'max:255'],
            'phone_number'       => ['nullable', 'string', 'max:255'],
            'emergency_contact'  => ['nullable', 'string', 'max:255'],
        ]);
        $fieldsToSave = array_merge($fieldsToSave, ['ic_number', 'phone_number', 'emergency_contact']);
    }

    $request->validate($rules);

    $user->fill($request->only($fieldsToSave));

    if ($user->isDirty('email')) {
        $user->email_verified_at = null;
    }

    $user->save();

    return Redirect::route('profile.edit')->with('status', 'profile-updated');
}

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}