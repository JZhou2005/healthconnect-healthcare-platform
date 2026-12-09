<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold">Edit draft prescription</h2></x-slot>
    <div class="mx-auto max-w-3xl p-4 sm:p-8">
        @include('encounters.feedback')
        <a href="{{ route('encounters.show', $encounter) }}" class="text-teal-700">Back to consultation</a>
        <form method="POST" action="{{ route('prescriptions.update', $prescription) }}" class="mt-4 rounded-xl bg-white p-6 shadow-sm">
            @csrf @method('PUT')
            <p class="mb-5">Prescription #{{ $prescription->id }} <span class="rounded bg-amber-100 px-2 py-1 text-sm">{{ $prescription->status }}</span></p>
            @include('prescriptions.form')
        </form>
    </div>
</x-app-layout>
