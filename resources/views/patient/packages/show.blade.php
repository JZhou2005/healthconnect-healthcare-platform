<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold text-slate-900">Package Details</h2></x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @include('partials.flash-messages')
            @php($isAvailable = $healthcarePackage->status === 'active')

            <a href="{{ route('patient.packages.index') }}" class="mb-5 inline-flex text-sm font-semibold text-teal-700 hover:text-teal-900">← Back to packages</a>
            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="{{ $isAvailable ? 'bg-gradient-to-r from-teal-800 to-cyan-700' : 'bg-gradient-to-r from-slate-700 to-slate-600' }} px-6 py-8 text-white sm:px-10">
                    <p class="text-sm font-semibold text-slate-100">{{ $isAvailable ? 'Available healthcare package' : 'Cancelled healthcare package' }}</p>
                    <h1 class="mt-2 text-3xl font-bold">{{ $healthcarePackage->package_name }}</h1>
                </div>
                <div class="p-6 sm:p-10">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Package price</p>
                            <p class="mt-1 text-xl font-bold text-slate-900">RM {{ number_format($healthcarePackage->price, 2) }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Duration</p>
                            <p class="mt-1 text-xl font-bold text-slate-900">{{ $healthcarePackage->duration }} days</p>
                        </div>
                    </div>
                    <div class="mt-8">
                        <h2 class="font-bold text-slate-900">About this package</h2>
                        <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $healthcarePackage->description }}</p>
                    </div>
                    @if($isAvailable)
                        <div class="mt-8 rounded-xl border border-teal-100 bg-teal-50 p-5">
                            <p class="text-sm font-semibold text-teal-900">No online payment is required.</p>
                            <p class="mt-1 text-sm text-teal-800">Selecting the package records your registration and sends a confirmation notification.</p>
                        </div>
                        <form action="{{ route('patient.packages.register', $healthcarePackage) }}" method="POST" class="mt-8" onsubmit="return confirm('Register for this healthcare package?');">
                            @csrf
                            <button type="submit" class="w-full rounded-lg bg-teal-700 px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-teal-800 sm:w-auto">Register for this package</button>
                        </form>
                    @else
                        <div class="mt-8 rounded-xl border border-rose-200 bg-rose-50 p-5 text-rose-900">
                            <p class="font-bold">This package is currently unavailable.</p>
                            <p class="mt-1 text-sm">Please contact the clinic for more information.</p>
                        </div>
                        <button type="button" disabled class="mt-8 cursor-not-allowed rounded-lg bg-slate-200 px-5 py-3 text-sm font-bold text-slate-500">Selection unavailable</button>
                    @endif
                </div>
            </article>
        </div>
    </div>
</x-app-layout>
