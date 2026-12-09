<div class="grid gap-5 sm:grid-cols-2">
    <label class="block sm:col-span-2">Medication
        <select name="medication_id" required class="mt-1 block w-full rounded-lg border-slate-300">
            <option value="">Choose medication</option>
            @foreach($medications as $medication)
                <option value="{{ $medication->id }}" @selected(old('medication_id', $prescription->medication_id ?? '') == $medication->id)>{{ $medication->name }} ({{ $medication->dosage_unit }}) — {{ $medication->stock_quantity }} in stock</option>
            @endforeach
        </select>
    </label>
    @foreach(['dosage' => 'Dosage', 'frequency' => 'Frequency', 'duration' => 'Duration'] as $field => $label)
        <label class="block">{{ $label }}<input name="{{ $field }}" required maxlength="100" value="{{ old($field, $prescription->$field ?? '') }}" class="mt-1 block w-full rounded-lg border-slate-300"></label>
    @endforeach
    <label class="block sm:col-span-2">Instructions<textarea name="instructions" rows="3" class="mt-1 block w-full rounded-lg border-slate-300">{{ old('instructions', $prescription->instructions ?? '') }}</textarea></label>
</div>
<div class="mt-6 flex flex-wrap gap-4"><button class="rounded-lg bg-teal-700 px-4 py-2 text-white">Save draft</button><a href="{{ route('encounters.show', $encounter) }}" class="px-4 py-2">Cancel</a></div>
