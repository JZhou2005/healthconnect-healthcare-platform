<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div><p class="text-sm font-semibold text-teal-700">Personal daily tracking</p><h2 class="text-2xl font-bold text-slate-900">Wellness Dashboard</h2></div>
            <a href="{{ route('patient.wellness.create') }}" class="rounded-lg bg-teal-700 px-5 py-2.5 text-center text-sm font-bold text-white hover:bg-teal-800">Record today’s activities</a>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @include('partials.flash-messages')

            <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">7-day steps</p><p class="mt-2 text-2xl font-black text-slate-900">{{ number_format($summary['steps']) }}</p></div>
                <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">7-day hydration</p><p class="mt-2 text-2xl font-black text-slate-900">{{ number_format($summary['hydration']) }} ml</p></div>
                <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">Average sleep</p><p class="mt-2 text-2xl font-black text-slate-900">{{ $summary['sleep'] }} hours</p></div>
                <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">7-day exercise</p><p class="mt-2 text-2xl font-black text-slate-900">{{ number_format($summary['exercise']) }} min</p></div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500"><tr><th class="px-5 py-4">Date</th><th class="px-5 py-4">Hydration</th><th class="px-5 py-4">Steps</th><th class="px-5 py-4">Sleep</th><th class="px-5 py-4">Exercise</th><th class="px-5 py-4 text-right">Actions</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($logs as $log)
                                <tr><td class="px-5 py-4 font-semibold text-slate-900">{{ $log->log_date->format('d M Y') }}</td><td class="px-5 py-4">{{ ($log->hydration_volume_ml ?? $log->hydration_ml) !== null ? number_format($log->hydration_volume_ml ?? $log->hydration_ml).' ml' : '—' }}</td><td class="px-5 py-4">{{ $log->step_count !== null ? number_format($log->step_count) : '—' }}</td><td class="px-5 py-4">{{ $log->sleep_hours !== null ? $log->sleep_hours.' h' : '—' }}</td><td class="px-5 py-4">{{ $log->exercise_minutes !== null ? $log->exercise_minutes.' min'.($log->exercise_type ? ' · '.$log->exercise_type : '') : '—' }}</td><td class="px-5 py-4"><div class="flex justify-end gap-3"><a href="{{ route('patient.wellness.edit', $log) }}" class="font-semibold text-teal-700">Edit</a><form method="POST" action="{{ route('patient.wellness.destroy', $log) }}" onsubmit="return confirm('Delete this wellness log?')">@csrf @method('DELETE')<button class="font-semibold text-rose-700">Delete</button></form></div></td></tr>
                            @empty
                                <tr><td colspan="6" class="px-6 py-12 text-center text-slate-500">No wellness logs yet. Add your first daily entry.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($logs->hasPages())<div class="mt-6">{{ $logs->links() }}</div>@endif
        </div>
    </div>
</x-app-layout>
