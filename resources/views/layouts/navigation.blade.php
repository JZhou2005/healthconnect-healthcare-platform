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
                </form>
            </div>
        </div>
    </div>
</nav>