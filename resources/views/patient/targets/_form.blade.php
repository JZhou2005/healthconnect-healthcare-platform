@php
    $target = $healthTarget ?? null;
    $category = old('target_category', $target?->target_category ?? $target?->target_type ?? 'steps');
    $targetSteps = old('target_steps', $category === 'steps' ? (int) $target?->target_value : 10000);
    $targetSleep = old('target_sleep_hours', $category === 'sleep' ? (float) $target?->target_value : 8);
    $bottleSize = old('bottle_size_ml', '500');
    $bottleCount = old('daily_bottle_count', $category === 'hydration' && $target ? max(1, round((float) $target->target_value / 500)) : 5);
    $customBottleSize = old('custom_bottle_size_ml', 500);
@endphp

<div x-data="{
    category: '{{ $category }}',
    bottleSize: '{{ $bottleSize }}',
    customBottleSize: {{ (int) $customBottleSize }},
    bottleCount: {{ (int) $bottleCount }},
    bottleMl() { return this.bottleSize === 'custom' ? Number(this.customBottleSize || 0) : Number(this.bottleSize || 0) },
    hydrationMl() { return this.bottleMl() * Number(this.bottleCount || 0) }
}">
    <fieldset>
        <legend class="text-lg font-bold text-slate-900">Choose your health goal</legend>
        <p class="mt-1 text-sm text-slate-500">Select one simple activity to work on every day.</p>
        <div class="mt-5 grid gap-4 sm:grid-cols-3">
            <label class="cursor-pointer rounded-2xl border p-5 transition" :class="category === 'steps' ? 'border-teal-600 bg-teal-50 ring-2 ring-teal-100' : 'border-slate-200 bg-white'">
                <input type="radio" name="target_category" value="steps" x-model="category" required @checked($category === 'steps') class="sr-only">
                <span class="text-3xl">🚶</span><span class="mt-3 block font-bold text-slate-900">Walk More</span><span class="mt-1 block text-sm text-slate-500">Set your daily step goal</span>
            </label>
            <label class="cursor-pointer rounded-2xl border p-5 transition" :class="category === 'hydration' ? 'border-teal-600 bg-teal-50 ring-2 ring-teal-100' : 'border-slate-200 bg-white'">
                <input type="radio" name="target_category" value="hydration" x-model="category" required @checked($category === 'hydration') class="sr-only">
                <span class="text-3xl">💧</span><span class="mt-3 block font-bold text-slate-900">Drink More Water</span><span class="mt-1 block text-sm text-slate-500">Plan bottles for each day</span>
            </label>
            <label class="cursor-pointer rounded-2xl border p-5 transition" :class="category === 'sleep' ? 'border-teal-600 bg-teal-50 ring-2 ring-teal-100' : 'border-slate-200 bg-white'">
                <input type="radio" name="target_category" value="sleep" x-model="category" required @checked($category === 'sleep') class="sr-only">
                <span class="text-3xl">😴</span><span class="mt-3 block font-bold text-slate-900">Improve Sleep</span><span class="mt-1 block text-sm text-slate-500">Choose daily sleeping hours</span>
            </label>
        </div>
        @error('target_category')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
    </fieldset>

    <div x-show="category === 'steps'" x-cloak class="mt-8 rounded-2xl bg-slate-50 p-6">
        <label for="target_steps" class="block text-base font-bold text-slate-900">How many steps would you like to walk each day?</label>
        <div class="mt-3 flex items-center gap-3"><input id="target_steps" name="target_steps" type="number" min="100" max="200000" value="{{ $targetSteps }}" x-bind:disabled="category !== 'steps'" x-bind:required="category === 'steps'" @disabled($category !== 'steps') @required($category === 'steps') class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-600 focus:ring-teal-600"><span class="font-semibold text-slate-600">steps/day</span></div>
        @error('target_steps')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>

    <div x-show="category === 'hydration'" x-cloak class="mt-8 rounded-2xl bg-slate-50 p-6">
        <h3 class="text-base font-bold text-slate-900">How many bottles would you like to drink each day?</h3>
        <div class="mt-4 grid gap-5 sm:grid-cols-2">
            <div><label for="bottle_size_ml" class="block text-sm font-semibold text-slate-700">Bottle size</label><select id="bottle_size_ml" name="bottle_size_ml" x-model="bottleSize" x-bind:disabled="category !== 'hydration'" x-bind:required="category === 'hydration'" @disabled($category !== 'hydration') @required($category === 'hydration') class="mt-2 block w-full rounded-lg border-slate-300"><option value="250">250 ml</option><option value="500">500 ml</option><option value="750">750 ml</option><option value="1000">1000 ml</option><option value="custom">Custom size</option></select>@error('bottle_size_ml')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
            <div><label for="daily_bottle_count" class="block text-sm font-semibold text-slate-700">Bottles per day</label><input id="daily_bottle_count" name="daily_bottle_count" type="number" min="1" max="30" x-model="bottleCount" x-bind:disabled="category !== 'hydration'" x-bind:required="category === 'hydration'" @disabled($category !== 'hydration') @required($category === 'hydration') class="mt-2 block w-full rounded-lg border-slate-300">@error('daily_bottle_count')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
            <div x-show="bottleSize === 'custom'" class="sm:col-span-2"><label for="custom_bottle_size_ml" class="block text-sm font-semibold text-slate-700">Custom bottle size (ml)</label><input id="custom_bottle_size_ml" name="custom_bottle_size_ml" type="number" min="50" max="5000" x-model="customBottleSize" x-bind:disabled="category !== 'hydration' || bottleSize !== 'custom'" x-bind:required="category === 'hydration' && bottleSize === 'custom'" @disabled($category !== 'hydration' || $bottleSize !== 'custom') @required($category === 'hydration' && $bottleSize === 'custom') class="mt-2 block w-full rounded-lg border-slate-300">@error('custom_bottle_size_ml')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
        </div>
        <div class="mt-5 rounded-xl bg-blue-50 p-4 text-blue-900">Your daily water goal: <strong x-text="(hydrationMl() / 1000).toFixed(2) + ' L'"></strong> <span class="text-sm" x-text="'(' + hydrationMl() + ' ml)'"></span></div>
    </div>

    <div x-show="category === 'sleep'" x-cloak class="mt-8 rounded-2xl bg-slate-50 p-6">
        <label for="target_sleep_hours" class="block text-base font-bold text-slate-900">How many hours would you like to sleep each day?</label>
        <div class="mt-3 flex items-center gap-3"><input id="target_sleep_hours" name="target_sleep_hours" type="number" min="1" max="24" step="0.25" value="{{ $targetSleep }}" x-bind:disabled="category !== 'sleep'" x-bind:required="category === 'sleep'" @disabled($category !== 'sleep') @required($category === 'sleep') class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-600 focus:ring-teal-600"><span class="font-semibold text-slate-600">hours/day</span></div>
        @error('target_sleep_hours')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>

    <div class="mt-8 flex justify-end gap-3 border-t border-slate-200 pt-6">
        <a href="{{ route('patient.targets.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700">Cancel</a>
        <button class="rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-800">Save daily goal</button>
    </div>
</div>
