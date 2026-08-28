<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-2xl font-bold text-slate-900">Daily Goal Progress</h2>
            <a href="{{ route('patient.targets.index') }}" class="text-sm font-semibold text-teal-700">Back to goals</a>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @include('partials.flash-messages')
            @php
                $category = $healthTarget->target_category ?? $healthTarget->target_type;
                $icon = ['steps' => '🚶', 'hydration' => '💧', 'sleep' => '🌙'][$category] ?? '🎯';
                $badge = ['unstarted' => 'bg-slate-100 text-slate-700', 'active' => 'bg-blue-100 text-blue-700', 'achieved' => 'bg-emerald-100 text-emerald-700', 'completed' => 'bg-emerald-100 text-emerald-700', 'failed' => 'bg-rose-100 text-rose-700', 'cancelled' => 'bg-amber-100 text-amber-700'][$healthTarget->status] ?? 'bg-slate-100 text-slate-700';
            @endphp

            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <div class="text-4xl">{{ $icon }}</div>
                        <h2 class="mt-3 text-3xl font-black text-slate-900">{{ $healthTarget->displayCategory() }}</h2>
                    </div>
                    <span class="self-start rounded-full px-4 py-2 text-sm font-bold {{ $badge }}">{{ $healthTarget->displayStatus() }}</span>
                </div>

                <div class="mt-8 rounded-xl bg-slate-50 p-5">
                    <div class="flex items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase text-slate-500">Daily goal: {{ $healthTarget->displayValue($healthTarget->target_value) }} / day</p>
                            <p class="mt-3 text-xs font-bold uppercase text-slate-500">Today's progress</p>
                            <p class="mt-1 text-xl font-black text-slate-900">{{ $healthTarget->displayValue($healthTarget->current_value) }} of {{ $healthTarget->displayValue($healthTarget->target_value) }}</p>
                        </div>
                        <p class="text-2xl font-black text-teal-700">{{ $healthTarget->progressPercentage() }}%</p>
                    </div>
                    <div class="mt-4 h-4 overflow-hidden rounded-full bg-slate-200">
                        <div class="h-full rounded-full bg-teal-600" style="width: {{ $healthTarget->progressPercentage() }}%"></div>
                    </div>
                </div>

                @if(!in_array($healthTarget->status, ['cancelled', 'failed'], true))
                    <div class="mt-6 rounded-xl border border-teal-200 bg-teal-50 p-5">
                        <h3 class="font-bold text-teal-900">Progress updates automatically</h3>
                        <p class="mt-1 text-sm text-teal-800">Record today's activities and this goal will use your saved wellness data. You do not need to enter progress twice.</p>
                        <a href="{{ route('patient.wellness.create') }}" class="mt-4 inline-block rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-bold text-white">Record today’s activities</a>
                    </div>
                @endif

                <div class="mt-8 flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-6">
                    @if(!in_array($healthTarget->status, ['cancelled'], true))
                        <a href="{{ route('patient.targets.edit', $healthTarget) }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700">Edit goal</a>
                    @endif
                    @if(!in_array($healthTarget->status, ['cancelled', 'achieved', 'completed', 'failed'], true))
                        <form method="POST" action="{{ route('patient.targets.cancel', $healthTarget) }}">
                            @csrf
                            @method('PATCH')
                            <button class="rounded-lg bg-rose-700 px-5 py-2.5 text-sm font-bold text-white">Cancel goal</button>
                        </form>
                    @endif
                </div>
            </article>
        </div>
    </div>
</x-app-layout>
