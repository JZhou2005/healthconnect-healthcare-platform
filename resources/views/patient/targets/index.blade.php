<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-teal-700">Simple daily health goals</p>
                <h2 class="text-2xl font-bold text-slate-900">My Daily Goals</h2>
            </div>
            <a href="{{ route('patient.targets.create') }}" class="rounded-lg bg-teal-700 px-5 py-2.5 text-center text-sm font-bold text-white hover:bg-teal-800">Create Daily Goal</a>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            @include('partials.flash-messages')

            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @forelse($targets as $target)
                    @php
                        $category = $target->target_category ?? $target->target_type;
                        $icon = ['steps' => '🚶', 'hydration' => '💧', 'sleep' => '🌙'][$category] ?? '🎯';
                        $badge = ['unstarted' => 'bg-slate-100 text-slate-700', 'active' => 'bg-blue-100 text-blue-700', 'achieved' => 'bg-emerald-100 text-emerald-700', 'completed' => 'bg-emerald-100 text-emerald-700', 'failed' => 'bg-rose-100 text-rose-700', 'cancelled' => 'bg-amber-100 text-amber-700'][$target->status] ?? 'bg-slate-100 text-slate-700';
                    @endphp
                    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <span class="text-3xl" aria-hidden="true">{{ $icon }}</span>
                                <h3 class="mt-2 text-xl font-bold text-slate-900">{{ $target->displayCategory() }}</h3>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $badge }}">{{ $target->displayStatus() }}</span>
                        </div>

                        <dl class="mt-5 space-y-4 text-sm">
                            <div><dt class="font-semibold text-slate-500">Daily Goal</dt><dd class="mt-1 text-lg font-black text-slate-900">{{ $target->displayValue($target->target_value) }} / day</dd></div>
                            <div><dt class="font-semibold text-slate-500">Today's Progress</dt><dd class="mt-1 font-bold text-slate-800">{{ $target->displayValue($target->current_value) }} / {{ $target->displayValue($target->target_value) }}</dd></div>
                            <div><dt class="font-semibold text-slate-500">Progress</dt><dd class="mt-1 font-black text-teal-700">{{ $target->progressPercentage() }}%</dd></div>
                        </dl>
                        <div class="mt-4">
                            <div class="h-3 overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full bg-teal-600 transition-all" style="width: {{ $target->progressPercentage() }}%"></div>
                            </div>
                        </div>

                        <a href="{{ route('patient.targets.show', $target) }}" class="mt-6 inline-block text-sm font-bold text-teal-700">View goal →</a>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center md:col-span-2 lg:col-span-3">
                        <div class="text-4xl">🎯</div>
                        <h3 class="mt-3 font-bold text-slate-800">No daily goals yet</h3>
                        <p class="mt-2 text-sm text-slate-500">Choose a walking, hydration, or sleep goal to begin.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
