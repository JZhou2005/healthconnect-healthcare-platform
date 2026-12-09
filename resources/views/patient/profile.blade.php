<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-bold text-slate-900">Patient Profile</h2>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 space-y-6">
            <a href="javascript:history.back()" class="inline-flex text-sm font-semibold text-teal-700 hover:text-teal-900">← Back</a>

            <!-- Patient Details Header -->
            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="bg-gradient-to-r from-teal-800 to-cyan-700 px-6 py-6 text-white sm:px-8">
                    <p class="text-xs font-semibold uppercase tracking-wider text-teal-100">Patient Electronic Health Record</p>
                    <h1 class="mt-1 text-3xl font-bold">{{ $patient->name }}</h1>
                    <p class="text-sm text-teal-100 mt-1">{{ $patient->email }}</p>
                </div>
                <div class="p-6 sm:p-8 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">IC / Passport</p>
                        <p class="mt-1 font-bold text-slate-900">{{ $patient->ic_number ?? 'N/A' }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Phone Number</p>
                        <p class="mt-1 font-bold text-slate-900">{{ $patient->phone_number ?? 'N/A' }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Emergency Contact</p>
                        <p class="mt-1 font-bold text-slate-900">{{ $patient->emergency_contact ?? 'N/A' }}</p>
                    </div>
                </div>
            </article>

            <!-- Consultation History -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
                <h3 class="text-lg font-bold text-slate-900 mb-4">Consultation History</h3>
                @forelse($encounters as $encounter)
                    <div class="border-b border-slate-100 pb-4 mb-4 last:border-b-0 last:pb-0 last:mb-0">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-xs font-semibold text-teal-700 bg-teal-50 px-2.5 py-1 rounded-full">
                                {{ \Carbon\Carbon::parse($encounter->encounter_date)->format('d M Y, H:i') }}
                            </span>
                            <span class="text-xs text-slate-500">Doctor: {{ $encounter->doctor->name ?? 'N/A' }}</span>
                        </div>
                        <p class="text-sm font-semibold text-slate-800">Diagnosis: <span class="font-normal text-slate-600">{{ $encounter->diagnosis }}</span></p>
                        <p class="text-sm font-semibold text-slate-800 mt-1">Symptoms: <span class="font-normal text-slate-600">{{ $encounter->symptoms }}</span></p>
                        <p class="text-sm font-semibold text-slate-800 mt-1">Vitals: <span class="font-normal text-slate-600">{{ $encounter->vitals }}</span></p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No past consultation records found.</p>
                @endforelse
            </div>

            @include('patient.partials.module4-context')
        </div>
    </div>
</x-app-layout>
