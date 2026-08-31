<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold text-slate-900">Edit Wellness Log</h2></x-slot>
    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('patient.wellness.update', $patientWellnessLog) }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                @csrf
                @method('PUT')
                @include('patient.wellness._form')
            </form>
        </div>
    </div>
</x-app-layout>
