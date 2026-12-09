<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-2xl font-bold text-slate-900">Clinical Record #{{ $encounter->id }}</h2>
            <a href="{{ route('encounters.index') }}" class="text-sm font-semibold text-teal-700">Back to records</a>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            @include('encounters.feedback')

            @if(Auth::user()?->role === 'doctor')
                <a href="{{ route('encounters.edit', $encounter->id) }}" class="mb-4 inline-block font-bold text-teal-700">Edit consultation</a>
            @endif

            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="flex flex-wrap justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-teal-700">Consultation details</p>
                        <h3 class="mt-1 text-2xl font-black text-slate-900">
                            {{ is_object($encounter->patient) ? $encounter->patient->name : ($encounter->patient_name ?? 'Unknown patient') }}
                        </h3>
                    </div>
                    <p class="text-sm text-slate-500">
                        @if(!empty($encounter->encounter_date))
                            {{ is_a($encounter->encounter_date, 'Carbon\Carbon') || is_a($encounter->encounter_date, 'Illuminate\Support\Carbon') ? $encounter->encounter_date->format('d M Y, H:i') : \Carbon\Carbon::parse($encounter->encounter_date)->format('d M Y, H:i') }}
                        @endif
                    </p>
                </div>
                <dl class="mt-7 grid gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-bold uppercase text-slate-500">Vitals</dt>
                        <dd class="mt-1 text-slate-900">{{ $encounter->vitals }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase text-slate-500">Symptoms</dt>
                        <dd class="mt-1 text-slate-900">{{ $encounter->symptoms }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-bold uppercase text-slate-500">Diagnosis</dt>
                        <dd class="mt-1 text-slate-900">{{ $encounter->diagnosis }}</dd>
                    </div>
                </dl>
                @if(!empty($encounter->private_notes))
                    <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        <strong>Private notes:</strong> {{ $encounter->private_notes }}
                    </div>
                @endif
            </article>

            @if(!empty($encounter->patient))
                <div class="mt-5">
                    <a href="{{ route('patients.show', is_object($encounter->patient) ? $encounter->patient->id : $encounter->patient_id) }}" class="font-bold text-teal-700 hover:text-teal-900">
                        View Patient Profile →
                    </a>
                </div>
            @endif

            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="flex items-center justify-between gap-4">
                    <h3 class="text-xl font-bold text-slate-900">Digital prescriptions</h3>
                    @if(Auth::user()?->role === 'doctor')
                        <a href="{{ route('prescriptions.create', ['encounter_id' => $encounter->id]) }}" class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-bold text-white">New prescription</a>
                    @endif
                </div>

                @if(empty($encounter->prescriptions) || (is_countable($encounter->prescriptions) && count($encounter->prescriptions) === 0))
                    <p class="mt-6 text-sm text-slate-500">No prescriptions are linked to this consultation.</p>
                @else
                    <div class="mt-5 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr class="text-left text-xs font-bold uppercase text-slate-500">
                                    <th class="px-4 py-3">Medication</th>
                                    <th class="px-4 py-3">Dosage</th>
                                    <th class="px-4 py-3">Frequency</th>
                                    <th class="px-4 py-3">Duration / instructions</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($encounter->prescriptions as $prescription)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold">{{ $prescription->medication_name }}</td>
                                        <td class="px-4 py-3">{{ $prescription->dosage }}</td>
                                        <td class="px-4 py-3">{{ $prescription->frequency }}</td>
                                        <td class="px-4 py-3">{{ $prescription->duration }} — {{ $prescription->instructions }}</td>
                                        <td class="px-4 py-3">
                                            <span class="rounded bg-teal-50 px-2 py-1 text-xs font-bold text-teal-800">{{ $prescription->status }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            @if(Auth::user()?->role === 'doctor')
                                                @if($prescription->status === 'DRAFT')
                                                    <a class="font-bold text-teal-700 mr-2" href="{{ route('prescriptions.edit', $prescription) }}">Edit draft</a>
                                                @endif
                                                @if($prescription->status !== 'ISSUED')
                                                    <form action="{{ route('prescriptions.updateStatus', $prescription->id) }}" method="POST" class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="{{ $prescription->status === 'DRAFT' ? 'AUTHORIZED' : 'ISSUED' }}">
                                                        <button class="font-bold text-teal-700">{{ $prescription->status === 'DRAFT' ? 'Authorize' : 'Issue' }}</button>
                                                    </form>
                                                @else
                                                    <span class="font-semibold text-emerald-700">Issued</span>
                                                @endif
                                            @else
                                                <span class="font-semibold text-slate-500">{{ $prescription->status }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>