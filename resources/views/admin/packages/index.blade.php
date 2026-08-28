<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-teal-700">Administrator</p>
                <h2 class="text-2xl font-bold text-slate-900">Healthcare Packages</h2>
            </div>
            <a href="{{ route('admin.packages.create') }}" class="inline-flex justify-center rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Add package</a>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @include('partials.flash-messages')

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th class="px-6 py-4">Package</th>
                                <th class="px-6 py-4">Price</th>
                                <th class="px-6 py-4">Duration</th>
                                <th class="px-6 py-4">Registrations</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($packages as $package)
                                <tr class="text-sm text-slate-700">
                                    <td class="px-6 py-4">
                                        <p class="font-semibold text-slate-900">{{ $package->package_name }}</p>
                                        <p class="mt-1 max-w-md truncate text-xs text-slate-500">{{ $package->description }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 font-medium">RM {{ number_format($package->price, 2) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4">{{ $package->duration }} days</td>
                                    <td class="px-6 py-4">{{ $package->active_registrations_count }}</td>
                                    <td class="px-6 py-4">
                                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $package->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $package->status === 'active' ? 'Active' : 'Cancelled' }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <a href="{{ route('admin.packages.edit', $package) }}" class="font-semibold text-teal-700 hover:text-teal-900">Edit</a>
                                        @if ($package->status === 'active')
                                            <form action="{{ route('admin.packages.deactivate', $package) }}" method="POST" class="ml-3 inline" onsubmit="return confirm('Cancel this package? Patients will still see it as unavailable.');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="font-semibold text-rose-700 hover:text-rose-900">Cancel package</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">No healthcare packages found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($packages->hasPages())
                    <div class="border-t border-slate-200 px-6 py-4">{{ $packages->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
