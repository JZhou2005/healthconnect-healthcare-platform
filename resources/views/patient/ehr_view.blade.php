<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            {{ __('Electronic Health Record (EHR) Portal') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- EHR Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <div>
                    <h2 class="text-2xl font-bold text-blue-600 mb-1 flex items-center gap-2">
                        📂 Electronic Health Record (EHR) Portal
                    </h2>
                    <p class="text-slate-500 text-sm">View your personal consultation history and drug dosage guides securely.</p>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 border border-emerald-200">
                    🔒 Secure Patient Portal
                </span>
            </div>

            @if($encounters->isEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 text-center p-12">
                    <p class="text-slate-500 text-base font-medium">No historical clinical records found for your account.</p>
                </div>
            @else
                @foreach($encounters as $encounter)
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                        <!-- Encounter Summary Header -->
                        <div class="bg-slate-50 border-b border-slate-200 px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                            <h3 class="text-base font-semibold text-slate-900">
                                🩺 Consultation Date: <span class="font-bold text-slate-800">{{ \Carbon\Carbon::parse($encounter->encounter_date)->format('M d, Y - h:i A') }}</span>
                            </h3>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-sky-100 text-sky-800 border border-sky-200">
                                Attending: Dr. {{ $encounter->doctor->name ?? 'N/A' }}
                            </span>
                        </div>

                        <div class="p-6 space-y-6">
                            <!-- Vitals & Symptoms -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="p-4 bg-slate-50 rounded-lg border border-slate-100">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block mb-1">Vital Signs Recorded</span>
                                    <p class="text-sm font-semibold text-slate-800">{{ $encounter->vitals }}</p>
                                </div>
                                <div class="p-4 bg-slate-50 rounded-lg border border-slate-100">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block mb-1">Reported Symptoms</span>
                                    <p class="text-sm text-slate-800">{{ $encounter->symptoms }}</p>
                                </div>
                            </div>

                            <!-- Clinical Diagnosis -->
                            <div>
                                <h4 class="text-sm font-bold text-blue-600 mb-2">Clinical Diagnosis:</h4>
                                <div class="p-4 bg-blue-50/50 border-l-4 border-blue-500 rounded-r-lg text-sm text-slate-800">
                                    {{ $encounter->diagnosis }}
                                </div>
                            </div>

                            <!-- Private Doctor Notes -->
                            <div>
                                <h4 class="text-sm font-bold text-rose-600 mb-2">Doctor Confidential Notes:</h4>
                                <div class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-sm font-medium text-amber-900">
                                    {{ $encounter->private_notes }}
                                </div>
                            </div>

                            <!-- Prescriptions Table -->
                            <div>
                                <h4 class="text-sm font-bold text-emerald-600 mb-3 flex items-center gap-1">
                                    💊 Prescribed Medications & Dosage Guide
                                </h4>
                                
                                @if($encounter->prescriptions->isEmpty())
                                    <p class="text-slate-500 text-xs italic">No medications were prescribed during this clinical encounter.</p>
                                @else
                                    <div class="overflow-x-auto border border-slate-200 rounded-lg">
                                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                                            <thead class="bg-emerald-50 text-slate-700 font-semibold">
                                                <tr>
                                                    <th class="px-4 py-3">Medication</th>
                                                    <th class="px-4 py-3">Dosage</th>
                                                    <th class="px-4 py-3">Frequency</th>
                                                    <th class="px-4 py-3">Duration</th>
                                                    <th class="px-4 py-3">Dosage & Usage Instructions</th>
                                                    <th class="px-4 py-3">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-200 bg-white text-slate-800">
                                                @foreach($encounter->prescriptions as $prescription)
                                                    <tr class="hover:bg-slate-50 transition-colors">
                                                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $prescription->medication_name }}</td>
                                                        <td class="px-4 py-3">
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-800 border border-slate-200">
                                                                {{ $prescription->dosage }}
                                                            </span>
                                                        </td>
                                                        <td class="px-4 py-3">{{ $prescription->frequency }}</td>
                                                        <td class="px-4 py-3">{{ $prescription->duration }}</td>
                                                        <td class="px-4 py-3 text-xs text-slate-500">
                                                            @if($prescription->instructions)
                                                                ℹ️ {{ $prescription->instructions }}
                                                            @else
                                                                Standard daily dosage as directed.
                                                            @endif
                                                        </td>
                                                        <td class="px-4 py-3">
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ $prescription->status == 'ISSUED' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                                                                {{ $prescription->status }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</x-app-layout>