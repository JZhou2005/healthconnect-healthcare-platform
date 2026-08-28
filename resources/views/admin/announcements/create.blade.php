<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold text-slate-900">Create System Announcement</h2></x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            @include('partials.flash-messages')
            <form action="{{ route('admin.announcements.store') }}" method="POST" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                @csrf
                <div>
                    <label for="audience" class="block text-sm font-semibold text-slate-700">Audience</label>
                    <select id="audience" name="audience" required class="mt-2 block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-600 focus:ring-teal-600">
                        <option value="all" @selected(old('audience') === 'all')>All users</option>
                        <option value="patient" @selected(old('audience') === 'patient')>Patients only</option>
                        <option value="doctor" @selected(old('audience') === 'doctor')>Doctors only</option>
                        <option value="administrator" @selected(old('audience') === 'administrator')>Administrators only</option>
                    </select>
                    @error('audience')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div class="mt-6">
                    <label for="title" class="block text-sm font-semibold text-slate-700">Title</label>
                    <input id="title" name="title" type="text" value="{{ old('title') }}" required maxlength="50" class="mt-2 block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-600 focus:ring-teal-600">
                    @error('title')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div class="mt-6">
                    <label for="message" class="block text-sm font-semibold text-slate-700">Message</label>
                    <textarea id="message" name="message" rows="6" required maxlength="200" class="mt-2 block w-full rounded-lg border-slate-300 shadow-sm focus:border-teal-600 focus:ring-teal-600">{{ old('message') }}</textarea>
                    @error('message')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div class="mt-8 flex justify-end border-t border-slate-200 pt-6">
                    <button type="submit" class="rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-800">Send announcement</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
