<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-teal-700">Administrator</p>
                <h2 class="text-2xl font-bold text-slate-900">Package, Schedule & Audit Management</h2>
            </div>
            <a href="{{ route('admin.packages.create') }}" class="mt-3 inline-flex items-center justify-center rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700">
                + Add Healthcare Package
            </a>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">

            <!-- MEMBER 1 FEATURE: Front Desk - Arrival Management -->
            <div>
                <h3 class="text-lg font-bold text-slate-900 mb-4">🏥 Arrival Management</h3>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h4 class="text-base font-bold text-slate-900">Today's Waiting Patients</h4>
                    <p class="mt-1 text-sm text-slate-500 mb-5">Mark a patient as arrived once they physically check in at the front desk.</p>

                    @if(isset($waitingTickets) && count($waitingTickets) > 0)
                        <div class="space-y-6">
                            @foreach($waitingTickets as $doctorId => $tickets)
                                <div>
                                    <h5 class="text-sm font-bold text-slate-800 mb-3">
                                        {{ $tickets->first()->doctor->name ?? 'Doctor #' . $doctorId }}
                                    </h5>
                                    
                                    <div class="space-y-3">
                                        @foreach($tickets as $queue)
                                            <div class="flex items-center justify-between p-4 rounded-2xl border border-slate-200 bg-white shadow-xs">
                                                <div class="flex items-center space-x-3">
                                                    <span class="font-bold text-slate-900 text-base">#{{ $queue->ticket_number ?? $queue->id }}</span>
                                                    <span class="text-sm text-slate-600 font-medium">{{ $queue->patient->name ?? 'Patient' }}</span>
                                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                                        Waiting
                                                    </span>
                                                </div>

                                                <form action="{{ route('staff.queue.mark-arrived', $queue->id) }}" method="POST" class="shrink-0">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="inline-flex items-center space-x-1.5 rounded-full bg-indigo-600 px-5 py-2 text-xs font-bold text-white shadow-xs hover:bg-indigo-700 transition">
                                                        <span class="flex h-4 w-4 items-center justify-center rounded bg-emerald-500 text-[10px] text-white font-bold">✓</span>
                                                        <span>MARK ARRIVED</span>
                                                    </button>
                                                </form>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-slate-400 italic">No patients currently waiting for any doctor.</p>
                    @endif
                </div>
            </div>

            <!-- YOUR FEATURES: Schedule Tracking & Global Booking Audit -->
            <div>
                <h3 class="text-lg font-bold text-slate-900 mb-4">📅 Schedule Tracking & Auditing</h3>
                <div class="grid gap-6 sm:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h4 class="text-base font-bold text-slate-900">Schedule Tracking</h4>
                        <p class="mt-1 text-sm text-slate-500">View global calendar views, doctor shifts, and appointment tracking.</p>
                        <a href="{{ route('admin.bookings.audit') }}" class="mt-4 inline-block rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700">
                            Open Schedule Calendar &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <!-- MEMBER 4 FEATURES: Package & Analytics Stats -->
            <div>
                <h3 class="text-lg font-bold text-slate-900 mb-4">📦 Package & Notification Overview</h3>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">Active packages</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ $activePackagesCount ?? $activePackages ?? 0 }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">Active registrations</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ $activeRegistrationsCount ?? $activeRegistrations ?? 0 }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">Notifications sent</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ $notificationsSentCount ?? $notificationsSent ?? 0 }}</p>
                    </div>
                </div>
            </div>

           <!-- RECENT PACKAGES & COMMUNICATION CENTRE SECTION -->
<div class="grid gap-6 lg:grid-cols-3 items-stretch">

    <!-- Left Container: Recent Packages Table -->
    <div class="lg:col-span-2 bg-white p-6 shadow-xs flex flex-col justify-between" style="border-radius: 20px; border: 1px solid #e2e8f0;">
        <div>
            <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-2">
                <h4 class="text-base font-bold text-slate-900">Recent packages</h4>
                <a href="{{ route('admin.packages.index') }}" class="text-sm font-semibold hover:underline" style="color: #0d534b;">
                    Manage all
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($recentPackages ?? [] as $package)
                    <div class="flex items-center justify-between py-3.5">
                        <div>
                            <p class="font-bold text-slate-900 text-sm">{{ $package->name ?? $package->title ?? 'Package' }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $package->duration_days ?? $package->validity_days ?? 30 }} days · RM {{ number_format($package->price ?? 0, 2) }}
                            </p>
                        </div>
                        <div>
                            @if(strtolower($package->status ?? '') === 'active')
                                <span class="inline-flex items-center px-3 py-1 text-xs font-semibold" style="border-radius: 9999px; background-color: #d1fae5; color: #065f46;">
                                    Active
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 text-xs font-semibold" style="border-radius: 9999px; background-color: #f1f5f9; color: #475569;">
                                    {{ ucfirst($package->status ?? 'Cancelled') }}
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400 italic py-4">No recent packages found.</p>
                @endforelse
            </div>
        </div>
    </div>

   <!-- Right Container: Communication Centre Card -->
<div class="lg:col-span-1 text-white flex flex-col justify-between h-full" style="border-radius: 24px; background-color: #0d534b; padding: 32px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden;">
    <div style="margin-bottom: 32px;">
        <p style="font-size: 13px; font-weight: 600; color: #80c8bc; margin: 0 0 12px 0; letter-spacing: 0.025em;">Communication centre</p>
        <h3 style="font-size: 22px; font-weight: 700; color: #ffffff; margin: 0 0 16px 0; line-height: 1.25;">Send a system announcement</h3>
        <p style="font-size: 14px; color: #bfe3de; margin: 0; line-height: 1.6;">
            Notify all users or choose only patients, doctors, or administrators.
        </p>
    </div>
    <div>
        <a href="{{ route('admin.announcements.create') }}" class="inline-block transition-colors" style="border-radius: 12px; background-color: #ffffff; color: #0d534b; padding: 12px 20px; font-size: 14px; font-weight: 700; text-decoration: none; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            Create announcement
        </a>
    </div>
</div>

</div>

        </div>
    </div>
</x-app-layout>