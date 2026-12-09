<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <div class="flex items-center justify-between gap-3">
        <h3 class="text-lg font-bold text-slate-900">Wellness History</h3>
        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Latest 10 records</span>
    </div>

    @if($wellnessLogs->isNotEmpty())
        <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Steps</th>
                        <th class="px-4 py-3">Water</th>
                        <th class="px-4 py-3">Sleep</th>
                        <th class="px-4 py-3">Exercise</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($wellnessLogs as $log)
                        @php($hydration = $log->hydration_volume_ml ?? $log->hydration_ml)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900">{{ $log->log_date?->format('d M Y') ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $log->step_count !== null ? number_format($log->step_count) : '—' }}</td>
                            <td class="px-4 py-3">{{ $hydration !== null ? number_format($hydration).' ml' : '—' }}</td>
                            <td class="px-4 py-3">{{ $log->sleep_hours !== null ? $log->sleep_hours.' h' : '—' }}</td>
                            <td class="px-4 py-3">{{ $log->exercise_minutes !== null ? $log->exercise_minutes.' min'.($log->exercise_type ? ' · '.$log->exercise_type : '') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="mt-4 text-sm text-slate-500">No wellness records found.</p>
    @endif
</section>

<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <div class="flex items-center justify-between gap-3">
        <h3 class="text-lg font-bold text-slate-900">Health Targets</h3>
        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Personal goals</span>
    </div>

    @if($healthTargets->isNotEmpty())
        <div class="mt-5 grid gap-4 md:grid-cols-2">
            @foreach($healthTargets as $target)
                <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <h4 class="font-bold text-slate-900">{{ $target->displayCategory() }}</h4>
                        <span class="rounded-full bg-white px-2.5 py-1 text-xs font-bold text-slate-700">{{ $target->displayStatus() }}</span>
                    </div>
                    <p class="mt-3 text-sm text-slate-600">Goal: <strong class="text-slate-900">{{ $target->displayValue($target->target_value) }} / day</strong></p>
                    <p class="mt-1 text-sm text-slate-600">Progress: <strong class="text-teal-700">{{ $target->displayValue($target->current_value) }}</strong> ({{ $target->progressPercentage() }}%)</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $target->start_date?->format('d M Y') ?? '—' }} to {{ $target->end_date?->format('d M Y') ?? '—' }}</p>
                </article>
            @endforeach
        </div>
    @else
        <p class="mt-4 text-sm text-slate-500">No health targets found.</p>
    @endif
</section>
