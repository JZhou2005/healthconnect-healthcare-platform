@php
    $currentUser = Auth::user();
    $isPatient = $currentUser && strtolower($currentUser->role ?? '') === 'patient';
    $isDoctor = $currentUser && strtolower($currentUser->role ?? '') === 'doctor';
    
    // Updated: Includes 'system administrator' and 'system_admin'
    $isAdministrator = $currentUser && in_array(strtolower($currentUser->role ?? ''), ['administrator', 'admin', 'system administrator', 'system_admin', 'superadmin'], true);
    
    $unreadNotificationCount = 0;
    if ($currentUser && method_exists($currentUser, 'healthConnectNotifications')) {
        $unreadNotificationCount = $currentUser->healthConnectNotifications()->where('status', 'unread')->count();
    }
@endphp

<nav x-data="{ open: false }" class="bg-white border-b border-slate-200 shadow-xs">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center min-w-0">
                <!-- Logo -->
                <div class="shrink-0 flex items-center me-6">
                    <a href="{{ route('dashboard') }}" aria-label="HealthConnect dashboard">
                        <x-application-logo class="block h-9 w-auto fill-current text-teal-700" />
                    </a>
                </div>

                <!-- Desktop Navigation Links -->
                <div class="hidden sm:flex sm:items-center gap-3 lg:gap-5 overflow-x-auto no-scrollbar py-2">
                    <!-- Dashboard -->
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard', 'patient.dashboard', 'doctor.dashboard', 'admin.dashboard')" class="whitespace-nowrap shrink-0">
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    <!-- Patient-Only Links -->
                    @if($isPatient)
                        @if(Route::has('patient.packages.index'))
                            <x-nav-link :href="route('patient.packages.index')" :active="request()->routeIs('patient.packages.*')" class="whitespace-nowrap shrink-0">
                                {{ __('Packages') }}
                            </x-nav-link>
                        @endif
                        @if(Route::has('patient.wellness.index'))
                            <x-nav-link :href="route('patient.wellness.index')" :active="request()->routeIs('patient.wellness.*')" class="whitespace-nowrap shrink-0">
                                {{ __('Wellness Logs') }}
                            </x-nav-link>
                        @endif
                        @if(Route::has('patient.targets.index'))
                            <x-nav-link :href="route('patient.targets.index')" :active="request()->routeIs('patient.targets.*')" class="whitespace-nowrap shrink-0">
                                {{ __('Targets') }}
                            </x-nav-link>
                        @endif
                        @if(Route::has('patient.checkin.index'))
                            <x-nav-link :href="route('patient.checkin.index')" :active="request()->routeIs('patient.checkin.*')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                            <span>{{ __('Digital Check-In') }}</span>
                            </x-nav-link>
                        @endif
                        @if(Route::has('appointments.create'))
                            <x-nav-link :href="route('appointments.create')" :active="request()->routeIs('appointments.create')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                               <span>{{ __('Book Slot') }}</span>
                            </x-nav-link>
                        @endif
                        @if(Route::has('appointments.index'))
                            <x-nav-link :href="route('appointments.index')" :active="request()->routeIs('appointments.index')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                                <span>{{ __('My Bookings') }}</span>
                            </x-nav-link>
                        @endif
                        @if(Route::has('health-records.index'))
                            <x-nav-link :href="route('health-records.index')" :active="request()->routeIs('health-records.*')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                                <span>{{ __('Health Records') }}</span>
                            </x-nav-link>
                        @elseif(Route::has('medical-records.index'))
                            <x-nav-link :href="route('medical-records.index')" :active="request()->routeIs('medical-records.*')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                               <span>{{ __('Health Records') }}</span>
                            </x-nav-link>
                        @elseif(Route::has('patient.records.index'))
                            <x-nav-link :href="route('patient.records.index')" :active="request()->routeIs('patient.records.*')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                                <span>{{ __('Health Records') }}</span>
                            </x-nav-link>
                        @elseif(Route::has('records.index'))
                            <x-nav-link :href="route('records.index')" :active="request()->routeIs('records.*')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                                <span>{{ __('Health Records') }}</span>
                            </x-nav-link>
                        @endif
                    @endif

                    <!-- Doctor-Only Links -->
                    @if($isDoctor)
                        @if(Route::has('slots.index'))
                            <x-nav-link :href="route('slots.index')" :active="request()->routeIs('slots.*')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                                <span>{{ __('Manage Slots') }}</span>
                            </x-nav-link>
                        @endif
                        @if(Route::has('audit.logs'))
                            <x-nav-link :href="route('audit.logs')" :active="request()->routeIs('audit.logs')" class="whitespace-nowrap shrink-0">
                                {{ __('Audit Logs') }}
                            </x-nav-link>
                        @endif
                    @endif

                    <!-- Admin-Only Links -->
                    @if($isAdministrator)
                        @if(Route::has('admin.packages.index'))
                            <x-nav-link :href="route('admin.packages.index')" :active="request()->routeIs('admin.packages.*')" class="whitespace-nowrap shrink-0">
                                {{ __('Manage Packages') }}
                            </x-nav-link>
                        @endif
                        @if(Route::has('admin.announcements.index'))
                            <x-nav-link :href="route('admin.announcements.index')" :active="request()->routeIs('admin.announcements.*')" class="whitespace-nowrap shrink-0">
                                {{ __('Announcements') }}
                            </x-nav-link>
                        @elseif(Route::has('admin.announcements.create'))
                            <x-nav-link :href="route('admin.announcements.create')" :active="request()->routeIs('admin.announcements.*')" class="whitespace-nowrap shrink-0">
                                {{ __('Announcements') }}
                            </x-nav-link>
                        @endif
                        @if(Route::has('admin.audit-logs'))
                            <x-nav-link :href="route('admin.audit-logs')" :active="request()->is('admin/audit-logs*')" class="whitespace-nowrap shrink-0">
                                {{ __('Clinical Audit') }}
                            </x-nav-link>
                        @elseif(Route::has('admin.clinical-audit.index'))
                            <x-nav-link :href="route('admin.clinical-audit.index')" :active="request()->routeIs('admin.clinical-audit.*')" class="whitespace-nowrap shrink-0">
                                {{ __('Clinical Audit') }}
                            </x-nav-link>
                        @else
                            <x-nav-link :href="url('/admin/audit-logs')" :active="request()->is('admin/audit-logs*')" class="whitespace-nowrap shrink-0">
                                {{ __('Clinical Audit') }}
                            </x-nav-link>
                        @endif
                    @endif

                    <!-- Non-Patient Links (Consultations & Analytics) -->
                    @if(!$isPatient)
                        @if(Route::has('encounters.index'))
                            <x-nav-link :href="route('encounters.index')" :active="request()->routeIs('encounters.*')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                               <span>{{ __('Consultation Records') }}</span>
                            </x-nav-link>
                        @endif
                        @if(Route::has('analytics.index'))
                            <x-nav-link :href="route('analytics.index')" :active="request()->routeIs('analytics.*')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                                 <span>{{ __('Analytics') }}</span>
                            </x-nav-link>
                        @elseif(Route::has('admin.analytics'))
                            <x-nav-link :href="route('admin.analytics')" :active="request()->routeIs('admin.analytics')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                                <span>{{ __('Analytics') }}</span>
                            </x-nav-link>
                        @endif
                    @endif

                    <!-- Shared / Notifications Link -->
                    @if(Route::has('notifications.index'))
                        <x-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                            <span>{{ __('Notifications') }}</span>
                            @if($unreadNotificationCount > 0)
                                <span class="ms-1.5 rounded-full bg-rose-600 px-2 py-0.5 text-xs font-bold text-white">{{ $unreadNotificationCount }}</span>
                            @endif
                        </x-nav-link>
                    @endif

                    <!-- Live Queue Display -->
                    @if(Route::has('queue.display'))
                        <x-nav-link :href="route('queue.display')" :active="request()->routeIs('queue.display')" target="_blank" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                             <span>{{ __('Live Queue') }}</span>
                        </x-nav-link>
                    @elseif(Route::has('staff.queue'))
                        <x-nav-link :href="route('staff.queue')" :active="request()->routeIs('staff.queue')" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                             <span>{{ __('Live Queue') }}</span>
                        </x-nav-link>
                    @else
                        <x-nav-link :href="url('/queue-board')" target="_blank" class="whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                             <span>{{ __('Live Queue') }}</span>
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <!-- Right Side Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6 shrink-0">
                @if($currentUser)
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-slate-500 transition hover:text-slate-700 focus:outline-none whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">👤 <span>{{ $currentUser->name }}</span></span>
                                <svg class="ms-1 h-4 w-4 fill-current" viewBox="0 0 20 20" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Profile') }}
                            </x-dropdown-link>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @endif
            </div>

            <!-- Mobile Hamburger Button -->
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
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard', 'patient.dashboard', 'doctor.dashboard', 'admin.dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            @if($isPatient)
                @if(Route::has('patient.packages.index'))
                    <x-responsive-nav-link :href="route('patient.packages.index')" :active="request()->routeIs('patient.packages.*')">
                        {{ __('Healthcare Packages') }}
                    </x-responsive-nav-link>
                @endif
                @if(Route::has('patient.wellness.index'))
                    <x-responsive-nav-link :href="route('patient.wellness.index')" :active="request()->routeIs('patient.wellness.*')">
                        {{ __('Wellness Logs') }}
                    </x-responsive-nav-link>
                @endif
                @if(Route::has('patient.targets.index'))
                    <x-responsive-nav-link :href="route('patient.targets.index')" :active="request()->routeIs('patient.targets.*')">
                        {{ __('Wellness Targets') }}
                    </x-responsive-nav-link>
                @endif
                @if(Route::has('patient.checkin.index'))
                    <x-responsive-nav-link :href="route('patient.checkin.index')" :active="request()->routeIs('patient.checkin.*')">
                         {{ __('Digital Check-In') }}
                    </x-responsive-nav-link>
                @endif
                @if(Route::has('appointments.create'))
                    <x-responsive-nav-link :href="route('appointments.create')" :active="request()->routeIs('appointments.create')">
                         {{ __('Book Slot') }}
                    </x-responsive-nav-link>
                @endif
                @if(Route::has('appointments.index'))
                    <x-responsive-nav-link :href="route('appointments.index')" :active="request()->routeIs('appointments.index')">
                         {{ __('My Bookings') }}
                    </x-responsive-nav-link>
                @endif
                @if(Route::has('health-records.index'))
                    <x-responsive-nav-link :href="route('health-records.index')" :active="request()->routeIs('health-records.*')">
                         {{ __('Health Records') }}
                    </x-responsive-nav-link>
                @elseif(Route::has('medical-records.index'))
                    <x-responsive-nav-link :href="route('medical-records.index')" :active="request()->routeIs('medical-records.*')">
                         {{ __('Health Records') }}
                    </x-responsive-nav-link>
                @elseif(Route::has('patient.records.index'))
                    <x-responsive-nav-link :href="route('patient.records.index')" :active="request()->routeIs('patient.records.*')">
                         {{ __('Health Records') }}
                    </x-responsive-nav-link>
                @elseif(Route::has('records.index'))
                    <x-responsive-nav-link :href="route('records.index')" :active="request()->routeIs('records.*')">
                         {{ __('Health Records') }}
                    </x-responsive-nav-link>
                @endif
            @endif

            @if($isDoctor)
                @if(Route::has('slots.index'))
                    <x-responsive-nav-link :href="route('slots.index')" :active="request()->routeIs('slots.*')">
                         {{ __('Manage Slots') }}
                    </x-responsive-nav-link>
                @endif
                @if(Route::has('audit.logs'))
                    <x-responsive-nav-link :href="route('audit.logs')" :active="request()->routeIs('audit.logs')">
                        {{ __('Audit Logs') }}
                    </x-responsive-nav-link>
                @endif
            @endif

            @if($isAdministrator)
                @if(Route::has('admin.packages.index'))
                    <x-responsive-nav-link :href="route('admin.packages.index')" :active="request()->routeIs('admin.packages.*')">
                        {{ __('Manage Packages') }}
                    </x-responsive-nav-link>
                @endif
                @if(Route::has('admin.announcements.index'))
                    <x-responsive-nav-link :href="route('admin.announcements.index')" :active="request()->routeIs('admin.announcements.*')">
                        {{ __('Announcements') }}
                    </x-responsive-nav-link>
                @elseif(Route::has('admin.announcements.create'))
                    <x-responsive-nav-link :href="route('admin.announcements.create')" :active="request()->routeIs('admin.announcements.*')">
                        {{ __('Announcements') }}
                    </x-responsive-nav-link>
                @endif
                @if(Route::has('admin.audit-logs'))
                    <x-responsive-nav-link :href="route('admin.audit-logs')" :active="request()->is('admin/audit-logs*')">
                        {{ __('Clinical Audit') }}
                    </x-responsive-nav-link>
                @elseif(Route::has('admin.clinical-audit.index'))
                    <x-responsive-nav-link :href="route('admin.clinical-audit.index')" :active="request()->routeIs('admin.clinical-audit.*')">
                        {{ __('Clinical Audit') }}
                    </x-responsive-nav-link>
                @else
                    <x-responsive-nav-link :href="url('/admin/audit-logs')" :active="request()->is('admin/audit-logs*')">
                        {{ __('Clinical Audit') }}
                    </x-responsive-nav-link>
                @endif
            @endif

            @if(!$isPatient)
                @if(Route::has('encounters.index'))
                    <x-responsive-nav-link :href="route('encounters.index')" :active="request()->routeIs('encounters.*')">
                         {{ __('Consultations') }}
                    </x-responsive-nav-link>
                @endif
                @if(Route::has('analytics.index'))
                    <x-responsive-nav-link :href="route('analytics.index')" :active="request()->routeIs('analytics.*')">
                         {{ __('Analytics') }}
                    </x-responsive-nav-link>
                @elseif(Route::has('admin.analytics'))
                    <x-responsive-nav-link :href="route('admin.analytics')" :active="request()->routeIs('admin.analytics')">
                         {{ __('Analytics') }}
                    </x-responsive-nav-link>
                @endif
            @endif

            @if(Route::has('notifications.index'))
                <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                    {{ __('Notifications') }}@if($unreadNotificationCount > 0) ({{ $unreadNotificationCount }})@endif
                </x-responsive-nav-link>
            @endif

            @if(Route::has('queue.display'))
                <x-responsive-nav-link :href="route('queue.display')" target="_blank">
                     {{ __('Live Queue Display') }}
                </x-responsive-nav-link>
            @elseif(Route::has('staff.queue'))
                <x-responsive-nav-link :href="route('staff.queue')">
                     {{ __('Live Queue') }}
                </x-responsive-nav-link>
            @else
                <x-responsive-nav-link :href="url('/queue-board')" target="_blank">
                     {{ __('Live Queue Display') }}
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive User Profile Section -->
        @if($currentUser)
            <div class="pt-4 pb-1 border-t border-slate-200">
                <div class="px-4">
                    <div class="font-medium text-base text-slate-800">{{ $currentUser->name }}</div>
                    <div class="font-medium text-sm text-slate-500">{{ $currentUser->email }}</div>
                </div>

                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('profile.edit')">
                        👤 {{ __('Profile') }}
                    </x-responsive-nav-link>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                            🚪 {{ __('Log Out') }}
                        </x-responsive-nav-link>
                    </form>
                </div>
            </div>
        @endif
    </div>
</nav>