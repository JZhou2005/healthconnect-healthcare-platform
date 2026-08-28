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
                <x-responsive-nav-link :href="route('profile.edit')">{{ __('Profile') }}</x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Log Out') }}</x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
