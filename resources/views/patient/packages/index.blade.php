<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-teal-700">Patient services</p>
            <h2 class="text-2xl font-bold text-slate-900">Healthcare Packages</h2>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @include('partials.flash-messages')

            <div class="mb-8 max-w-2xl">
                <h3 class="text-xl font-bold text-slate-900">Choose support that fits your health goals</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">Review the available packages and register without an online payment step. Clinic staff can provide any further instructions.</p>
            </div>

            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($packages as $package)
                    @php
                        $registration = $registrations->get($package->package_id);
                        $isAvailable = $package->status === 'active';
                    @endphp
                    <article class="flex flex-col rounded-2xl border {{ $isAvailable ? 'border-slate-200' : 'border-rose-200' }} bg-white p-6 shadow-sm transition {{ $isAvailable ? 'hover:-translate-y-0.5 hover:shadow-md' : '' }}">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex flex-wrap gap-2">
                                <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-800">{{ $package->duration }} days</span>
                                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $isAvailable ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $isAvailable ? 'Active' : 'Cancelled' }}</span>
                            </div>
                            <p class="text-lg font-bold text-slate-900">RM {{ number_format($package->price, 2) }}</p>
                        </div>
                        <h3 class="mt-5 text-xl font-bold text-slate-900">{{ $package->package_name }}</h3>
                        <p class="mt-3 flex-1 text-sm leading-6 text-slate-600">{{ Str::limit($package->description, 150) }}</p>
                        @if (! $isAvailable)
                            <div class="mt-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                                <p class="font-bold">This package is currently unavailable.</p>
                                <p class="mt-1">Please contact the clinic for more information.</p>
                                @if($registration)<p class="mt-2 font-semibold">Your existing registration remains recorded.</p>@endif
                            </div>
                            <button type="button" disabled class="mt-4 cursor-not-allowed rounded-lg bg-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-500">Selection unavailable</button>
                        @elseif ($registration)
                            <div class="mt-6 rounded-lg bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                                Active until {{ $registration->end_date?->format('d M Y') ?? 'date to be confirmed' }}
                            </div>
                        @else
                            <a href="{{ route('patient.packages.show', $package) }}" class="mt-6 inline-flex justify-center rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">View package</a>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500 md:col-span-2 xl:col-span-3">No packages are available at this time.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
