<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-teal-700">Member 4 consultation support</p>
                <h2 class="text-2xl font-bold text-slate-900">Patient Health Context</h2>
            </div>
            <a href="{{ route('doctor.dashboard') }}" class="text-sm font-semibold text-teal-700 hover:text-teal-900">Back to dashboard</a>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if($error)
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-900" role="alert">
                    {{ $error }}
                </div>
            @endif

            @if($context)
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Patient information</p>
                    <div class="mt-2 flex flex-wrap items-baseline gap-x-5 gap-y-1">
                        <h3 class="text-2xl font-black text-slate-900">{{ $context['patient']['name'] }}</h3>
                        <p class="text-sm font-semibold text-slate-500">Patient ID: {{ $context['patient']['id'] }}</p>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-xl font-bold text-slate-900">Active Healthcare Packages</h3>
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">{{ count($context['activePackages']) }} active</span>
                    </div>
                    @if(count($context['activePackages']))
                        <div class="mt-5 grid gap-4 md:grid-cols-2">
                            @foreach($context['activePackages'] as $package)
                                <article class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                                    <h4 class="font-bold text-slate-900">{{ $package['name'] }}</h4>
                                    <p class="mt-1 text-sm font-semibold text-emerald-800">Status: Active</p>
                                    <p class="mt-2 text-sm text-slate-600">
                                        {{ $package['startDate'] ? 'From '.$package['startDate'] : 'Start date not recorded' }}
                                        ·
                                        {{ $package['endDate'] ? 'Valid until '.$package['endDate'] : 'No end date' }}
                                    </p>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 text-sm text-slate-500">No active healthcare packages are recorded.</p>
                    @endif
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-xl font-bold text-slate-900">Today's Health Targets</h3>
                    @if(count($context['dailyTargets']))
                        <div class="mt-5 grid gap-4 md:grid-cols-3">
                            @foreach($context['dailyTargets'] as $target)
                                <article class="rounded-xl border border-slate-200 p-4">
                                    <div class="flex items-start justify-between gap-2">
                                        <h4 class="font-bold text-slate-900">{{ $target['name'] }}</h4>
                                        <span class="rounded-full bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-700">{{ str_replace('_', ' ', ucfirst($target['status'])) }}</span>
                                    </div>
                                    <p class="mt-3 text-sm text-slate-600">Target: <strong class="text-slate-900">{{ $target['targetDisplay'] }}</strong></p>
                                    <p class="mt-1 text-sm text-slate-600">Current: <strong class="text-teal-700">{{ $target['currentDisplay'] }}</strong></p>
                                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-teal-600" style="width: {{ $target['progressPercentage'] }}%"></div></div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 text-sm text-slate-500">No daily health targets are recorded.</p>
                    @endif
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-xl font-bold text-slate-900">Recent Wellness Records</h3>
                    @if(count($context['recentWellness']))
                        <div class="mt-5 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50"><tr class="text-left text-xs font-bold uppercase text-slate-500"><th class="px-4 py-3">Date</th><th class="px-4 py-3">Steps</th><th class="px-4 py-3">Water</th><th class="px-4 py-3">Sleep</th><th class="px-4 py-3">Exercise</th><th class="px-4 py-3">Weight</th><th class="px-4 py-3">Glucose</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($context['recentWellness'] as $record)
                                        <tr><td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900">{{ $record['date'] ?? '—' }}</td><td class="px-4 py-3">{{ $record['steps'] !== null ? number_format($record['steps']) : '—' }}</td><td class="px-4 py-3">{{ $record['hydrationMl'] !== null ? number_format($record['hydrationMl']).' ml' : '—' }}</td><td class="px-4 py-3">{{ $record['sleepHours'] !== null ? $record['sleepHours'].' h' : '—' }}</td><td class="px-4 py-3">{{ $record['exerciseMinutes'] !== null ? $record['exerciseMinutes'].' min' : '—' }}</td><td class="px-4 py-3">{{ $record['weightKg'] !== null ? $record['weightKg'].' kg' : '—' }}</td><td class="px-4 py-3">{{ $record['bloodGlucoseLevel'] !== null ? $record['bloodGlucoseLevel'] : '—' }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="mt-4 text-sm text-slate-500">No recent wellness records are recorded.</p>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
