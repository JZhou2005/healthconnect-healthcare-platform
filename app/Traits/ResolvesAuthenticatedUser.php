<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;

trait ResolvesAuthenticatedUser
{
    protected function authId(int $demoUserId = 1): int
    {
        if (Auth::check()) {
            return (int) Auth::id();
        }

        if (app()->environment('local')) {
            return $demoUserId;
        }

        abort(403, 'You must be logged in to perform this action.');
    }
}
