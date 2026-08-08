<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-slate-800 leading-tight flex items-center gap-2">
            📊 Clinic Daily Operations Analytics
        </h2>
    </x-slot>

    <div class="py-8 bg-slate-100 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Today's Summary Stat Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Total Served -->
                <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wide text-slate-500">Patients Served</p>
                        <p class="text-4xl font-extrabold text-emerald-600 mt-1">{{ $totalServed }}</p>
                        <p class="text-xs text-slate-400 mt-1">Out of {{ $totalTickets }} tickets issued today</p>
                    </div>
                    <div class="bg-emerald-100 p-3 rounded-xl text-emerald-600 text-3xl">✅</div>
                </div>

                <!-- Avg Wait Time -->
                <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wide text-slate-500">Avg Wait Time</p>
                        <p class="text-4xl font-extrabold text-blue-600 mt-1">{{ $avgWaitMinutes }} <span class="text-lg font-bold">min</span></p>
                        <p class="text-xs text-slate-400 mt-1">From booking to called</p>
                    </div>
                    <div class="bg-blue-100 p-3 rounded-xl text-blue-600 text-3xl">⏳</div>
                </div>

                <!-- Avg Consultation Time -->
                <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wide text-slate-500">Avg Consult Time</p>
                        <p class="text-4xl font-extrabold text-indigo-600 mt-1">{{ $avgConsultMinutes }} <span class="text-lg font-bold">min</span></p>
                        <p class="text-xs text-slate-400 mt-1">Duration with doctor</p>
                    </div>
                    <div class="bg-indigo-100 p-3 rounded-xl text-indigo-600 text-3xl">🩺</div>
                </div>

                <!-- Skipped Tickets -->
                <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wide text-slate-500">Skipped / No-Show</p>
                        <p class="text-4xl font-extrabold text-amber-600 mt-1">{{ $totalSkipped }}</p>
                        <p class="text-xs text-slate-400 mt-1">Unresponsive tickets</p>
                    </div>
                    <div class="bg-amber-100 p-3 rounded-xl text-amber-600 text-3xl">⏭️</div>
                </div>
            </div>

            <!-- Doctor Workload & Performance Table -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4 border-b pb-3">
                    <h3 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                        👨‍⚕️ Doctor Daily Performance
                    </h3>
                    <span class="text-xs font-bold uppercase bg-slate-200 text-slate-700 px-3 py-1 rounded-full">
                        Today's Overview
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 text-xs font-extrabold uppercase">
                                <th class="p-4">Doctor Name</th>
                                <th class="p-4 text-center">Total Tickets</th>
                                <th class="p-4 text-center">Completed</th>
                                <th class="p-4 text-center">In Progress</th>
                                <th class="p-4 text-center">Waiting</th>
                                <th class="p-4 text-center">Skipped</th>
                                <th class="p-4 text-right">Completion Rate</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm font-semibold text-slate-700">
                            @forelse($doctorStats as $doc)
                                @php
                                    $rate = $doc['total'] > 0 ? round(($doc['completed'] / $doc['total']) * 100, 1) : 0;
                                @endphp
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="p-4 flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-blue-500 text-white flex items-center justify-center font-bold">
                                            {{ substr($doc['name'], 0, 2) }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-900">{{ $doc['name'] }}</div>
                                            <div class="text-xs text-slate-400 font-normal">{{ $doc['email'] }}</div>
                                        </div>
                                    </td>
                                    <td class="p-4 text-center font-bold text-slate-900">{{ $doc['total'] }}</td>
                                    <td class="p-4 text-center">
                                        <span class="bg-emerald-100 text-emerald-800 text-xs px-2.5 py-1 rounded-full font-extrabold">
                                            {{ $doc['completed'] }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-center">
                                        <span class="bg-blue-100 text-blue-800 text-xs px-2.5 py-1 rounded-full font-extrabold">
                                            {{ $doc['inConsultation'] }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-center">
                                        <span class="bg-amber-100 text-amber-800 text-xs px-2.5 py-1 rounded-full font-extrabold">
                                            {{ $doc['waiting'] }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-center">
                                        <span class="bg-slate-100 text-slate-600 text-xs px-2.5 py-1 rounded-full font-extrabold">
                                            {{ $doc['skipped'] }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <div class="w-24 bg-slate-200 rounded-full h-2 overflow-hidden">
                                                <div class="bg-emerald-500 h-2 rounded-full" style="width: {{ $rate }}%"></div>
                                            </div>
                                            <span class="text-xs font-extrabold text-slate-600">{{ $rate }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-6 text-center text-slate-400 italic">No doctor data available.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>