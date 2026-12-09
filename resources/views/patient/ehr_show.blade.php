<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold">Health record {{ $encounter->record_id }}</h2></x-slot>
    <style>@media print { nav, header, .no-print { display: none !important; } body, main { background: white !important; } article { box-shadow: none !important; } }</style>
    <div class="mx-auto max-w-5xl p-4 sm:p-8">
        <div class="no-print">@include('encounters.feedback')<div class="mb-5 flex gap-5"><a href="{{ route('patient.records.index') }}" class="text-teal-700">Back to history</a><button type="button" onclick="window.print()" class="rounded-lg bg-teal-700 px-4 py-2 text-white">Print record</button></div></div>
        <article class="rounded-xl bg-white p-6 shadow-sm">
            <h1 class="text-2xl font-bold">HealthConnect — {{ $encounter->record_id }}</h1>
            <p>{{ $encounter->encounter_date?->format('d M Y, H:i') }} | Attending doctor: {{ $encounter->doctor_name ?? 'N/A' }}</p>
            <dl class="my-6 grid gap-4 sm:grid-cols-2">
                @foreach(['vitals' => 'Vital signs', 'symptoms' => 'Symptoms', 'diagnosis' => 'Diagnosis'] as $field => $label)
                    <div><dt class="font-bold">{{ $label }}</dt><dd class="whitespace-pre-wrap">{{ $encounter->$field }}</dd></div>
                @endforeach
            </dl>
            <h2 class="text-xl font-bold">Prescriptions</h2>
            @forelse($encounter->prescriptions as $prescription)
                <section class="mt-4 break-inside-avoid rounded-lg border p-4">
                    <h3 class="font-bold">{{ $prescription->medication_name }} <span class="rounded bg-teal-50 px-2 py-1 text-xs text-teal-800">{{ $prescription->status }}</span></h3>
                    <p>Dosage: {{ $prescription->dosage }}</p><p>Frequency: {{ $prescription->frequency }}</p><p>Duration: {{ $prescription->duration }}</p>
                    <p class="whitespace-pre-wrap">Instructions: {{ $prescription->instructions ?? 'None recorded' }}</p>
                </section>
            @empty <p class="mt-4">No authorized or issued prescriptions.</p> @endforelse
        </article>
    </div>
</x-app-layout>
