@php($package = $healthcarePackage ?? null)

<div class="grid gap-6 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="package_name" class="block text-sm font-semibold text-slate-700">Package name</label>
        <input id="package_name" name="package_name" type="text" value="{{ old('package_name', $package?->package_name) }}" required maxlength="50" class="mt-2 block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-600 focus:ring-teal-600">
        @error('package_name')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>

    <div class="sm:col-span-2">
        <label for="description" class="block text-sm font-semibold text-slate-700">Description</label>
        <textarea id="description" name="description" rows="5" required maxlength="200" class="mt-2 block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-600 focus:ring-teal-600">{{ old('description', $package?->description) }}</textarea>
        @error('description')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="price" class="block text-sm font-semibold text-slate-700">Price (RM)</label>
        <input id="price" name="price" type="number" min="0" max="99999999.99" step="0.01" value="{{ old('price', $package?->price ?? 0) }}" required class="mt-2 block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-600 focus:ring-teal-600">
        @error('price')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="duration" class="block text-sm font-semibold text-slate-700">Duration (days)</label>
        <input id="duration" name="duration" type="number" min="1" max="3650" value="{{ old('duration', $package?->duration ?? 30) }}" required class="mt-2 block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-600 focus:ring-teal-600">
        @error('duration')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>

    <div class="sm:col-span-2">
        <label for="status" class="block text-sm font-semibold text-slate-700">Status</label>
        <select id="status" name="status" required class="mt-2 block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-600 focus:ring-teal-600">
            <option value="active" @selected(old('status', $package?->status ?? 'active') === 'active')>Active</option>
            <option value="cancelled" @selected(in_array(old('status', $package?->status), ['cancelled', 'inactive'], true))>Cancelled</option>
        </select>
        @error('status')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
</div>

<div class="mt-8 flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:justify-end">
    <a href="{{ route('admin.packages.index') }}" class="inline-flex justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
    <button type="submit" class="inline-flex justify-center rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">{{ $submitLabel }}</button>
</div>
