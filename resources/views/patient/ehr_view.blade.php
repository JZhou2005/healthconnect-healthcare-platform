<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold">My Medical History</h2></x-slot>
    <div class="mx-auto max-w-5xl p-4 sm:p-8">
        @include('encounters.feedback')
        <a class="mb-4 inline-block text-teal-700" href="{{ route('patient.dashboard') }}">Back to dashboard</a>
        @include('encounters.filters')
        <p class="mb-4">Doctor confidential notes are not displayed in the patient portal.</p>
        @forelse($encounters as $encounter)
            <article class="mb-4 rounded-xl bg-white p-6 shadow-sm">
                <h3 class="text-lg font-bold">{{ $encounter->record_id ?? data_get($encounter, 'id') }} — {{ is_string($encounter->encounter_date ?? null) ? \Carbon\Carbon::parse($encounter->encounter_date)->format('d M Y, H:i') : $encounter->encounter_date?->format('d M Y, H:i') }}</h3>
                <p>Attending doctor: {{ $encounter->doctor_name ?? 'N/A' }}</p>
                <p class="my-3">{{ $encounter->diagnosis }}</p>
                <a class="font-bold text-teal-700" href="{{ route('patient.records.show', $encounter->record_id ?? data_get($encounter, 'id')) }}">View record and prescription instructions</a>
            </article>
        @empty <p class="rounded-xl bg-white p-6">No records match your filters.</p> @endforelse
        {{ $encounters->links() }}
    </div>
</x-app-layout>