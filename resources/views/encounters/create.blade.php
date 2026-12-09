<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold text-slate-900">Record Consultation</h2></x-slot>
    <div class="bg-slate-50 py-10"><div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">@include('encounters.feedback') @if($errors->any())<div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">Please correct the highlighted fields.</div>@endif
        <form action="{{ route('encounters.store') }}" method="POST" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">@csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <div><label for="patient_id" class="block text-sm font-semibold text-slate-700">Patient</label><select id="patient_id" name="patient_id" required class="mt-2 block w-full rounded-lg border-slate-300"><option value="">Choose patient</option>@foreach($patients as $patient)<option value="{{ $patient->id }}" @selected(old('patient_id', $selectedPatientId) == $patient->id)>{{ $patient->name }} (ID {{ $patient->id }})</option>@endforeach</select><p class="mt-2 text-xs text-slate-500">Select a patient assigned to you to load their authorised health context.</p>@error('patient_id')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
                <div><label for="encounter_date" class="block text-sm font-semibold text-slate-700">Consultation date and time</label><input id="encounter_date" name="encounter_date" type="datetime-local" required value="{{ old('encounter_date', now()->format('Y-m-d\\TH:i')) }}" class="mt-2 block w-full rounded-lg border-slate-300">@error('encounter_date')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label for="vitals" class="block text-sm font-semibold text-slate-700">Vitals</label><input id="vitals" name="vitals" required maxlength="255" value="{{ old('vitals') }}" placeholder="BP: 120/80, pulse: 72" class="mt-2 block w-full rounded-lg border-slate-300">@error('vitals')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
                <div id="health-context-preview" class="sm:col-span-2 hidden rounded-xl border border-teal-100 bg-teal-50/60 p-5" aria-live="polite"></div>
                <div class="sm:col-span-2"><label for="symptoms" class="block text-sm font-semibold text-slate-700">Symptoms</label><textarea id="symptoms" name="symptoms" rows="3" required class="mt-2 block w-full rounded-lg border-slate-300">{{ old('symptoms') }}</textarea>@error('symptoms')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label for="diagnosis" class="block text-sm font-semibold text-slate-700">Clinical diagnosis</label><textarea id="diagnosis" name="diagnosis" rows="3" required class="mt-2 block w-full rounded-lg border-slate-300">{{ old('diagnosis') }}</textarea>@error('diagnosis')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label for="private_notes" class="block text-sm font-semibold text-slate-700">Private doctor notes</label><textarea id="private_notes" name="private_notes" rows="2" class="mt-2 block w-full rounded-lg border-slate-300">{{ old('private_notes') }}</textarea>@error('private_notes')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
            </div>
            <div class="mt-7 flex justify-end gap-3 border-t border-slate-200 pt-6"><a href="{{ route('encounters.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700">Cancel</a><button class="rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-bold text-white">Save consultation</button></div>
        </form>
    </div></div>

    <script>
        (() => {
            const patientSelect = document.getElementById('patient_id');
            const preview = document.getElementById('health-context-preview');
            if (!patientSelect || !preview) return;

            const escapeHtml = (value) => String(value ?? '—').replace(/[&<>"']/g, (character) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
            }[character]));

            const showMessage = (message, tone = 'teal') => {
                preview.className = `sm:col-span-2 rounded-xl border p-5 ${tone === 'rose' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-teal-100 bg-teal-50/60 text-slate-700'}`;
                preview.innerHTML = `<p class="text-sm font-semibold">${escapeHtml(message)}</p>`;
            };

            const renderContext = (context) => {
                const packages = context.activePackages || [];
                const targets = context.dailyTargets || [];
                const wellness = context.recentWellness || [];
                const packageList = packages.length
                    ? packages.map((item) => `<li><strong>${escapeHtml(item.name)}</strong> <span class="text-emerald-700">(Active)</span>${item.endDate ? ` · valid until ${escapeHtml(item.endDate)}` : ''}</li>`).join('')
                    : '<li>No active healthcare packages recorded.</li>';
                const targetList = targets.length
                    ? targets.map((item) => `<li><strong>${escapeHtml(item.name)}</strong>: ${escapeHtml(item.currentDisplay)} / ${escapeHtml(item.targetDisplay)} <span class="text-slate-500">(${escapeHtml(item.status.replaceAll('_', ' '))})</span></li>`).join('')
                    : '<li>No daily health targets recorded.</li>';
                const wellnessList = wellness.length
                    ? wellness.slice(0, 7).map((item) => `<li><strong>${escapeHtml(item.date)}</strong>: ${item.steps !== null && item.steps !== undefined ? escapeHtml(Number(item.steps).toLocaleString()) + ' steps' : 'steps —'}, ${item.hydrationMl !== null && item.hydrationMl !== undefined ? escapeHtml(item.hydrationMl) + ' ml water' : 'water —'}, ${item.sleepHours !== null && item.sleepHours !== undefined ? escapeHtml(item.sleepHours) + ' hours sleep' : 'sleep —'}</li>`).join('')
                    : '<li>No recent wellness records recorded.</li>';

                preview.className = 'sm:col-span-2 rounded-xl border border-teal-100 bg-teal-50/60 p-5 text-slate-700';
                preview.innerHTML = `<div class="flex flex-wrap items-center justify-between gap-2"><h3 class="text-lg font-bold text-slate-900">Patient Health Context</h3><span class="text-xs font-semibold text-slate-500">${escapeHtml(context.patient.name)} · ID ${escapeHtml(context.patient.id)}</span></div><div class="mt-4 grid gap-4 text-sm md:grid-cols-3"><div><h4 class="font-bold text-slate-900">Active Packages</h4><ul class="mt-1 list-disc space-y-1 pl-5">${packageList}</ul></div><div><h4 class="font-bold text-slate-900">Today's Targets</h4><ul class="mt-1 list-disc space-y-1 pl-5">${targetList}</ul></div><div><h4 class="font-bold text-slate-900">Recent Wellness</h4><ul class="mt-1 list-disc space-y-1 pl-5">${wellnessList}</ul></div></div>`;
            };

            const loadContext = async () => {
                const patientId = patientSelect.value;
                if (!patientId) {
                    preview.className = 'sm:col-span-2 hidden rounded-xl border border-teal-100 bg-teal-50/60 p-5';
                    preview.innerHTML = '';
                    return;
                }

                showMessage('Loading authorised patient health context…');
                try {
                    const response = await fetch(`{{ url('/api/v1/patients') }}/${patientId}/health-context`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin'
                    });
                    const payload = await response.json();
                    if (!response.ok) {
                        showMessage(payload.message || 'Patient health context is not available for this patient.', 'rose');
                        return;
                    }
                    renderContext(payload.data);
                } catch (error) {
                    showMessage('Patient health context is temporarily unavailable.', 'rose');
                }
            };

            patientSelect.addEventListener('change', loadContext);
            if (patientSelect.value) loadContext();
        })();
    </script>
</x-app-layout>
