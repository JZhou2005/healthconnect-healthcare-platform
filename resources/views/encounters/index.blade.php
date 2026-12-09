<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4"><div><p class="text-sm font-semibold text-teal-700">Doctor workspace</p><h2 class="text-2xl font-bold text-slate-900">Clinical Consultation Records</h2></div><a href="{{ route('encounters.create') }}" class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-bold text-white">New consultation</a></div>
    </x-slot>
    <div class="bg-slate-50 py-10"><div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        @include('encounters.feedback')
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-sm"><thead class="bg-slate-50"><tr class="text-left text-xs font-bold uppercase text-slate-500"><th class="px-6 py-4">Record</th><th class="px-6 py-4">Date</th><th class="px-6 py-4">Patient</th><th class="px-6 py-4">Diagnosis</th><th class="px-6 py-4 text-right">Action</th></tr></thead><tbody class="divide-y divide-slate-100">
            @forelse($encounters as $encounter)
                <tr><td class="px-6 py-4 font-semibold text-slate-900">#{{ $encounter->id }}</td><td class="px-6 py-4">{{ $encounter->encounter_date?->format('d M Y, H:i') }}</td><td class="px-6 py-4">{{ $encounter->patient->name ?? 'N/A' }}</td><td class="px-6 py-4">{{ Str::limit($encounter->diagnosis, 60) }}</td><td class="px-6 py-4 text-right"><a href="{{ route('encounters.show', $encounter) }}" class="font-bold text-teal-700">View</a> <a href="{{ route('encounters.edit', $encounter) }}" class="ml-3 font-bold text-teal-700">Edit</a></td></tr>
            @empty
                <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">No consultation records found.</td></tr>
            @endforelse
        </tbody></table></div>@if($encounters->hasPages())<div class="border-t border-slate-200 px-6 py-4">{{ $encounters->links() }}</div>@endif</div>
    </div></div>
</x-app-layout>
