@php
    $log = $patientWellnessLog ?? null;
    $hydration = (int) ($log?->hydration_volume_ml ?? $log?->hydration_ml ?? 0);
    $bottleSize = old('bottle_size_ml', '500');
    $bottleCount = old('bottle_count', $hydration > 0 ? max(1, round($hydration / 500)) : null);
    $customBottleSize = old('custom_bottle_size_ml', 500);
@endphp

<div x-data="{
    bottleSize: '{{ $bottleSize }}',
    customBottleSize: {{ (int) $customBottleSize }},
    bottleCount: {{ $bottleCount === null ? 'null' : (int) $bottleCount }},
    bottleMl() { return this.bottleSize === 'custom' ? Number(this.customBottleSize || 0) : Number(this.bottleSize || 0) },
    hydrationMl() { return this.bottleMl() * Number(this.bottleCount || 0) }
}">
    <div>
        <label for="log_date" class="block text-sm font-semibold text-slate-700">Which day are you recording?</label>
        <input id="log_date" name="log_date" type="date" required max="{{ now()->toDateString() }}" value="{{ old('log_date', $log?->log_date?->format('Y-m-d') ?? now()->toDateString()) }}" class="mt-2 block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-600 focus:ring-teal-600">
        @error('log_date')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>

    <section class="mt-7 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex gap-4"><span class="text-3xl">🚶</span><div><h3 class="text-lg font-bold text-slate-900">Exercise</h3><p class="text-sm text-slate-500">Record your movement for the day.</p></div></div>
        <div class="mt-5 grid gap-5 sm:grid-cols-3">
            <div><label for="step_count" class="block text-sm font-semibold text-slate-700">Steps completed</label><input id="step_count" name="step_count" type="number" min="0" max="200000" value="{{ old('step_count', $log?->step_count) }}" placeholder="Example: 6500" class="mt-2 block w-full rounded-lg border-slate-300">@error('step_count')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
            <div><label for="exercise_minutes" class="block text-sm font-semibold text-slate-700">Exercise duration</label><div class="mt-2 flex items-center gap-2"><input id="exercise_minutes" name="exercise_minutes" type="number" min="0" max="1440" value="{{ old('exercise_minutes', $log?->exercise_minutes) }}" placeholder="45" class="block w-full rounded-lg border-slate-300"><span class="text-sm font-semibold text-slate-500">min</span></div>@error('exercise_minutes')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
            <div><label for="exercise_type" class="block text-sm font-semibold text-slate-700">Exercise type</label><input id="exercise_type" name="exercise_type" maxlength="50" value="{{ old('exercise_type', $log?->exercise_type) }}" placeholder="Walking, cycling…" class="mt-2 block w-full rounded-lg border-slate-300">@error('exercise_type')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
        </div>
    </section>

    <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex gap-4"><span class="text-3xl">💧</span><div><h3 class="text-lg font-bold text-slate-900">Hydration</h3><p class="text-sm text-slate-500">Tell us the bottle size and how many you drank.</p></div></div>
        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div><label for="bottle_size_ml" class="block text-sm font-semibold text-slate-700">Bottle size</label><select id="bottle_size_ml" name="bottle_size_ml" x-model="bottleSize" class="mt-2 block w-full rounded-lg border-slate-300"><option value="250">250 ml</option><option value="500">500 ml</option><option value="750">750 ml</option><option value="1000">1000 ml</option><option value="custom">Custom size</option></select>@error('bottle_size_ml')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
            <div><label for="bottle_count" class="block text-sm font-semibold text-slate-700">Bottles consumed</label><input id="bottle_count" name="bottle_count" type="number" min="0" max="50" x-model="bottleCount" placeholder="Example: 3" class="mt-2 block w-full rounded-lg border-slate-300">@error('bottle_count')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
            <div x-show="bottleSize === 'custom'" class="sm:col-span-2"><label for="custom_bottle_size_ml" class="block text-sm font-semibold text-slate-700">Custom bottle size (ml)</label><input id="custom_bottle_size_ml" name="custom_bottle_size_ml" type="number" min="50" max="5000" x-model="customBottleSize" class="mt-2 block w-full rounded-lg border-slate-300">@error('custom_bottle_size_ml')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
        </div>
        <div x-show="hydrationMl() > 0" class="mt-5 rounded-xl bg-blue-50 p-4 text-blue-900">Total hydration: <strong x-text="hydrationMl() + ' ml'"></strong> <span x-text="'(' + (hydrationMl() / 1000).toFixed(2) + ' L)'" class="text-sm"></span></div>
    </section>

    <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex gap-4"><span class="text-3xl">😴</span><div><h3 class="text-lg font-bold text-slate-900">Sleep</h3><p class="text-sm text-slate-500">Record how long you slept.</p></div></div>
        <div class="mt-5"><label for="sleep_hours" class="block text-sm font-semibold text-slate-700">Sleep duration</label><div class="mt-2 flex max-w-sm items-center gap-2"><input id="sleep_hours" name="sleep_hours" type="number" min="0" max="24" step="0.25" value="{{ old('sleep_hours', $log?->sleep_hours) }}" placeholder="Example: 7.5" class="block w-full rounded-lg border-slate-300"><span class="font-semibold text-slate-500">hours</span></div>@error('sleep_hours')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
    </section>

    <div class="mt-8 flex justify-end gap-3 border-t border-slate-200 pt-6">
        <a href="{{ route('patient.wellness.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700">Cancel</a>
        <button class="rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-800">Save today’s activities</button>
    </div>
</div>
