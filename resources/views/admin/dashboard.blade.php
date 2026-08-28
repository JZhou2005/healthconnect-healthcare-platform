<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-teal-700">Administrator</p>
                <h2 class="text-2xl font-bold text-slate-900">Package and Notification Management</h2>
            </div>
            <a href="{{ route('admin.packages.create') }}" class="mt-3 inline-flex items-center justify-center rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800 sm:mt-0">
                Add healthcare package
            </a>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Active packages</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ $activePackages }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Active registrations</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ $activeRegistrations }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Notifications sent</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ $notificationsSent }}</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-[2fr,1fr]">
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                        <h3 class="font-bold text-slate-900">Recent packages</h3>
                        <a href="{{ route('admin.packages.index') }}" class="text-sm font-semibold text-teal-700 hover:text-teal-900">Manage all</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($recentPackages as $package)
                            <div class="flex items-center justify-between gap-4 px-6 py-4">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $package->package_name }}</p>
                                    <p class="text-sm text-slate-500">{{ $package->duration }} days · RM {{ number_format($package->price, 2) }}</p>
                                </div>
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $package->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                    {{ ucfirst($package->status) }}
                                </span>
                            </div>
                        @empty
                            <p class="px-6 py-8 text-sm text-slate-500">No healthcare packages have been added.</p>
                        @endforelse
                    </div>
                </section>

                <aside class="rounded-2xl bg-teal-800 p-6 text-white shadow-sm">
                    <p class="text-sm font-semibold text-teal-100">Communication centre</p>
                    <h3 class="mt-2 text-xl font-bold">Send a system announcement</h3>
                    <p class="mt-3 text-sm leading-6 text-teal-50">Notify all users or choose only patients, doctors, or administrators.</p>
                    <a href="{{ route('admin.announcements.create') }}" class="mt-6 inline-flex rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-teal-800 hover:bg-teal-50">
                        Create announcement
                    </a>
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
