
<nav x-data="{ open: false }" class="bg-white border-b border-slate-100 shadow-xs">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-blue-600" />
                    </a>
                </div>

                <!-- Desktop Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <!-- Dashboard -->
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard') || request()->routeIs('doctor.dashboard') || request()->routeIs('patient.dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    <!-- Live Queue Display (Public / All) -->
                    <x-nav-link :href="route('queue.display')" :active="request()->routeIs('queue.display')">
                        📺 {{ __('Live Queue Display') }}
                    </x-nav-link>

                    <!-- Doctor-Only Links -->
                    @if(auth()->check() && auth()->user()->role === 'doctor')
                        <x-nav-link :href="route('slots.index')" :active="request()->routeIs('slots.*')">
                            📅 {{ __('Manage Slots') }}
                        </x-nav-link>
                    @endif

                    <!-- Patient-Only Links -->
                    @if(auth()->check() && auth()->user()->role === 'patient')
                        <x-nav-link :href="route('patient.checkin.index')" :active="request()->routeIs('patient.checkin.*')">
                            📲 {{ __('Digital Check-In') }}
                        </x-nav-link>

                        <x-nav-link :href="route('appointments.create')" :active="request()->routeIs('appointments.create')">
                            🗓️ {{ __('Book Slot') }}
                        </x-nav-link>

                        <x-nav-link :href="route('appointments.index')" :active="request()->routeIs('appointments.index')">
                            📋 {{ __('My Bookings') }}
                        </x-nav-link>
                    @endif

                    <!-- Analytics (Shared / Admin / Doctor) -->
                    <x-nav-link :href="route('analytics.index')" :active="request()->routeIs('analytics.*')">
                        📊 {{ __('Analytics') }}

@php
    $currentUser = Auth::user();
    $isPatient = $currentUser->role === 'patient';
    $isAdministrator = in_array($currentUser->role, ['administrator', 'admin'], true);
    $unreadNotificationCount = $currentUser->healthConnectNotifications()->where('status', 'unread')->count();
@endphp

<nav x-data="{ open: false }" class="border-b border-slate-200 bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 justify-between">
            <div class="flex min-w-0">
                <div class="flex shrink-0 items-center">
                    <a href="{{ route('dashboard') }}" aria-label="HealthConnect dashboard">
                        <x-application-logo class="block h-9 w-auto fill-current text-teal-700" />
                    </a>
                </div>

                <div class="hidden items-center gap-7 sm:ms-8 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard', 'patient.dashboard', 'doctor.dashboard', 'admin.dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    @if($isPatient)
                        <x-nav-link :href="route('patient.packages.index')" :active="request()->routeIs('patient.packages.*')">
                            {{ __('Packages') }}
                        </x-nav-link>
                        <x-nav-link :href="route('patient.wellness.index')" :active="request()->routeIs('patient.wellness.*')">
                            {{ __('Wellness Logs') }}
                        </x-nav-link>
                        <x-nav-link :href="route('patient.targets.index')" :active="request()->routeIs('patient.targets.*')">
                            {{ __('Targets') }}
                        </x-nav-link>
                        <x-nav-link :href="route('patient.checkin.index')" :active="request()->routeIs('patient.checkin.*')">
                            {{ __('Check-In') }}
                        </x-nav-link>
                    @endif

                    @if($isAdministrator)
                        <x-nav-link :href="route('admin.packages.index')" :active="request()->routeIs('admin.packages.*')">
                            {{ __('Manage Packages') }}
                        </x-nav-link>
                        <x-nav-link :href="route('admin.announcements.create')" :active="request()->routeIs('admin.announcements.*')">
                            {{ __('Announcements') }}
                        </x-nav-link>
                    @endif

                    @if(!$isPatient)
                        <x-nav-link :href="route('analytics.index')" :active="request()->routeIs('analytics.index')">
                            {{ __('Analytics') }}
                        </x-nav-link>
                    @endif

                    <x-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                        {{ __('Notifications') }}
                        @if($unreadNotificationCount > 0)
                            <span class="ms-2 rounded-full bg-rose-600 px-2 py-0.5 text-xs font-bold text-white">{{ $unreadNotificationCount }}</span>
                        @endif
                    </x-nav-link>

                    <x-nav-link :href="route('queue.display')" target="_blank">
                        {{ __('Live Queue') }}

                    </x-nav-link>
                </div>
            </div>


            <!-- Direct User Navigation & Logout (Fixed without Dropdown Dependency) -->
            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-3">
                <a href="{{ route('profile.edit') }}" class="text-sm font-semibold text-slate-700 hover:text-slate-900 transition flex items-center gap-1.5 px-3 py-2 rounded-xl hover:bg-slate-50 border border-transparent hover:border-slate-200">
                    👤 {{ Auth::user()->name }}
                </a>

                <!-- Native HTML Logout Form -->
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 bg-red-50 hover:bg-red-600 border border-red-200 hover:border-red-600 text-red-600 hover:text-white font-bold text-xs rounded-xl transition-all cursor-pointer flex items-center gap-1">
                        🚪 {{ __('Log Out') }}
                    </button>
                </form>
            </div>

            <!-- Hamburger Button for Mobile -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-slate-400 hover:text-slate-500 hover:bg-slate-100 focus:outline-hidden focus:bg-slate-100 focus:text-slate-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />

            <div class="hidden sm:ms-6 sm:flex sm:items-center">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-slate-500 transition hover:text-slate-700 focus:outline-none">
                            <span>{{ $currentUser->name }}</span>
                            <svg class="ms-1 h-4 w-4 fill-current" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center rounded-md p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none" aria-label="Open navigation">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': !open}" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'inline-flex': open, 'hidden': !open}" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />

                    </svg>
                </button>
            </div>
        </div>
    </div>


    <!-- Responsive Mobile Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-t border-slate-200 bg-slate-50">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('queue.display')" :active="request()->routeIs('queue.display')">
                📺 {{ __('Live Queue Display') }}
            </x-responsive-nav-link>

            @if(auth()->check() && auth()->user()->role === 'doctor')
                <x-responsive-nav-link :href="route('slots.index')" :active="request()->routeIs('slots.*')">
                    📅 {{ __('Manage Slots') }}
                </x-responsive-nav-link>
            @endif

            @if(auth()->check() && auth()->user()->role === 'patient')
                <x-responsive-nav-link :href="route('patient.checkin.index')" :active="request()->routeIs('patient.checkin.*')">
                    📲 {{ __('Digital Check-In') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('appointments.create')" :active="request()->routeIs('appointments.create')">
                    🗓️ {{ __('Book Slot') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('appointments.index')" :active="request()->routeIs('appointments.index')">
                    📋 {{ __('My Bookings') }}
                </x-responsive-nav-link>
            @endif

            <x-responsive-nav-link :href="route('analytics.index')" :active="request()->routeIs('analytics.*')">
                📊 {{ __('Analytics') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive User Settings -->
        <div class="pt-4 pb-1 border-t border-slate-200">
            <div class="px-4">
                <div class="font-medium text-base text-slate-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-slate-500">{{ Auth::user()->email }}</div>

    <div :class="{'block': open, 'hidden': !open}" class="hidden sm:hidden">
        <div class="space-y-1 pb-3 pt-2">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard', 'patient.dashboard', 'doctor.dashboard', 'admin.dashboard')">{{ __('Dashboard') }}</x-responsive-nav-link>

            @if($isPatient)
                <x-responsive-nav-link :href="route('patient.packages.index')" :active="request()->routeIs('patient.packages.*')">{{ __('Healthcare Packages') }}</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('patient.wellness.index')" :active="request()->routeIs('patient.wellness.*')">{{ __('Wellness Logs') }}</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('patient.targets.index')" :active="request()->routeIs('patient.targets.*')">{{ __('Wellness Targets') }}</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('patient.checkin.index')" :active="request()->routeIs('patient.checkin.*')">{{ __('Digital Check-In') }}</x-responsive-nav-link>
            @endif

            @if($isAdministrator)
                <x-responsive-nav-link :href="route('admin.packages.index')" :active="request()->routeIs('admin.packages.*')">{{ __('Manage Packages') }}</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.announcements.create')" :active="request()->routeIs('admin.announcements.*')">{{ __('Announcements') }}</x-responsive-nav-link>
            @endif

            @if(!$isPatient)
                <x-responsive-nav-link :href="route('analytics.index')" :active="request()->routeIs('analytics.index')">{{ __('Analytics') }}</x-responsive-nav-link>
            @endif

            <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                {{ __('Notifications') }}@if($unreadNotificationCount > 0) ({{ $unreadNotificationCount }})@endif
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('queue.display')" target="_blank">{{ __('Live Queue Display') }}</x-responsive-nav-link>
        </div>

        <div class="border-t border-slate-200 pb-1 pt-4">
            <div class="px-4">
                <div class="text-base font-medium text-slate-800">{{ $currentUser->name }}</div>
                <div class="text-sm font-medium text-slate-500">{{ $currentUser->email }}</div>

            </div>
            <div class="mt-3 space-y-1">

                <x-responsive-nav-link :href="route('profile.edit')">
                    👤 {{ __('Profile') }}
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        🚪 {{ __('Log Out') }}
                    </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('profile.edit')">{{ __('Profile') }}</x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Log Out') }}</x-responsive-nav-link>

                </form>
            </div>
        </div>
    </div>
</nav>
