<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold">Edit consultation #{{ $encounter->id }}</h2></x-slot>
    <div class="mx-auto max-w-3xl p-4 sm:p-8">
        @include('encounters.feedback')
        <a class="text-teal-700" href="{{ route('encounters.show', $encounter) }}">Back to record</a>
        <form method="POST" action="{{ route('encounters.update', $encounter) }}" class="mt-4 space-y-5 rounded-xl bg-white p-6 shadow-sm">
            @csrf @method('PUT')
            <p>Patient: {{ $encounter->patient?->name }}. Patient and booking links cannot be changed here.</p>
            <label class="block">Consultation date<input class="mt-1 block w-full rounded-lg border-slate-300" type="datetime-local" name="encounter_date" required value="{{ old('encounter_date', $encounter->encounter_date?->format('Y-m-d\TH:i')) }}"></label>
            @foreach(['vitals' => 'Vital signs', 'symptoms' => 'Symptoms', 'diagnosis' => 'Diagnosis', 'private_notes' => 'Private doctor notes'] as $field => $label)
                <label class="block">{{ $label }}<textarea name="{{ $field }}" rows="3" class="mt-1 block w-full rounded-lg border-slate-300" @required($field !== 'private_notes')>{{ old($field, $encounter->$field) }}</textarea></label>
            @endforeach
            <div class="flex flex-wrap gap-4"><button class="rounded-lg bg-teal-700 px-4 py-2 text-white">Save changes</button><a href="{{ route('encounters.show', $encounter) }}" class="px-4 py-2">Cancel</a></div>
        </form>
    </div>
</x-app-layout>
