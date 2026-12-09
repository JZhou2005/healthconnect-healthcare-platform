<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold">Create digital prescription</h2></x-slot>
    <div class="mx-auto max-w-3xl p-4 sm:p-8">
        @include('encounters.feedback')
        <a href="{{ route('encounters.show', $encounter) }}" class="text-teal-700">Back to consultation</a>
        <form method="POST" action="{{ route('prescriptions.store') }}" class="mt-4 rounded-xl bg-white p-6 shadow-sm">
            @csrf <input type="hidden" name="clinical_encounter_id" value="{{ $encounter->id }}">
            <p class="mb-5">Consultation #{{ $encounter->id }} — {{ $encounter->patient?->name }} <span class="rounded bg-amber-100 px-2 py-1 text-sm">DRAFT</span></p>
            @include('prescriptions.form')
        </form>
    </div>
</x-app-layout>
