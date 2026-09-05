<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HealthConnect - Healthcare Management System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased min-h-screen flex flex-col justify-between">

    <!-- Top Centered Logo -->
    <header class="w-full max-w-7xl mx-auto px-6 py-8 flex items-center justify-center">
        <div class="flex items-center gap-2.5">
            <x-application-logo class="h-9 w-auto fill-current text-teal-700" />
            <span class="text-xl font-bold tracking-tight text-slate-900">HealthConnect</span>
        </div>
    </header>

    <!-- Main Compact Hero Card -->
    <main class="flex-1 flex items-center justify-center px-4 py-6">
        <div class="max-w-md w-full bg-white rounded-2xl shadow-lg border border-slate-100 p-6 sm:p-8 text-center">
            
            <!-- Icon Badge -->
            <div class="mx-auto w-14 h-14 rounded-2xl bg-teal-50 border border-teal-100 flex items-center justify-center mb-5 text-2xl shadow-xs">
                🩺
            </div>

            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
                Welcome to HealthConnect
            </h1>
            <p class="mt-2 text-sm text-slate-500 leading-relaxed">
                Please log in to your account or create a new profile to access health services and schedule management.
            </p>

            @auth
                <!-- Logged In State -->
                <div class="mt-6 pt-4 border-t border-slate-100">
                    <p class="text-xs text-slate-500 mb-3">Logged in as <span class="font-semibold text-slate-800">{{ Auth::user()->name }}</span></p>
                    <a href="{{ route('dashboard') }}" class="w-full inline-flex justify-center items-center rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800 transition">
                        Go to Dashboard &rarr;
                    </a>
                </div>
            @else
                <!-- Guest State: Action Buttons -->
                <div class="mt-6 space-y-3">
                    <a href="{{ route('login') }}" class="w-full inline-flex justify-center items-center rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800 transition">
                        Log In 
                    </a>

                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="w-full inline-flex justify-center items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition">
                            Create New Account
                        </a>
                    @endif
                </div>
            @endauth

        </div>
    </main>

    <!-- Footer -->
    <footer class="py-6 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} HealthConnect. All rights reserved.
    </footer>

</body>
</html>