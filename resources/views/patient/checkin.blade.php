<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Patient Check-In & Queue Status') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Flash Message Alerts -->
            @if (session('success'))
                <div class="p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50 border border-green-200" role="alert">
                    <span class="font-medium">Success!</span> {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 border border-red-200" role="alert">
                    <span class="font-medium">Error!</span> {{ session('error') }}
                </div>
            @endif

            <!-- Active Queue Ticket Banner -->
            @if($activeQueue)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border-l-4 border-indigo-600 p-6">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center">
                        <div>
                            <span class="px-3 py-1 text-xs font-semibold uppercase tracking-wider text-indigo-800 bg-indigo-100 rounded-full">
                                Active Queue Ticket
                            </span>
                            <h3 class="text-4xl font-extrabold text-gray-900 mt-2">
                                Ticket #{{ $activeQueue->ticket_number }}
                            </h3>
                            <p class="text-sm text-gray-600 mt-1">
                                Assigned Doctor: <span class="font-semibold text-gray-800">{{ \Illuminate\Support\Str::startsWith($activeQueue->doctor->name ?? '', 'Dr.') ? $activeQueue->doctor->name : 'Dr. ' . ($activeQueue->doctor->name ?? 'Doctor Assigned') }}</span>
                            </p>
                        </div>

                        <div class="mt-4 md:mt-0 text-left md:text-right">
                            <p class="text-xs text-gray-500 uppercase tracking-wider font-medium">Ticket Status</p>
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold mt-1
                                @if($activeQueue->status === 'in_consultation') bg-green-100 text-green-800
                                @elseif($activeQueue->status === 'arrived') bg-blue-100 text-blue-800
                                @else bg-yellow-100 text-yellow-800 @endif">
                                {{ ucfirst(str_replace('_', ' ', $activeQueue->status)) }}
                            </span>
                        </div>
                    </div>

                    @if($activeQueue->status === 'in_consultation')
                        <div class="mt-4 p-4 bg-green-50 border border-green-200 text-green-800 rounded-md text-sm font-semibold animate-pulse flex items-center gap-2">
                            <span>🔔</span> It's your turn! Please enter the doctor's consultation room now.
                        </div>
                    @elseif($activeQueue->status === 'arrived')
                        <div class="mt-4 p-4 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl text-sm font-medium flex items-center gap-2">
                            <span>✅</span> Arrival confirmed! Please take a seat in the waiting area. The doctor will call your ticket number shortly.
                        </div>
                    @else
                        <div class="mt-4 p-4 bg-yellow-50 border border-yellow-200 text-yellow-900 rounded-xl text-sm font-medium flex items-center gap-2">
                            <span>⏳</span> Ticket issued! Upon physical arrival at the clinic, please proceed to the reception counter so staff can mark you as arrived.
                        </div>
                    @endif
                </div>
            @endif

            <!-- Today's Scheduled Appointments Table -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">
                    Today's Appointments ({{ \Carbon\Carbon::today()->format('F d, Y') }})
                </h3>

                @if($appointments->isEmpty())
                    <p class="text-gray-500 text-sm italic">You have no appointments scheduled for today.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Scheduled Time</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Appointment Status</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($appointments as $appointment)
                                    @php
                                        $statusClean = strtolower($appointment->status);
                                    @endphp
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            {{ \Illuminate\Support\Str::startsWith($appointment->doctor->name ?? '', 'Dr.') ? $appointment->doctor->name : 'Dr. ' . ($appointment->doctor->name ?? 'Assigned') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium
                                                @if($statusClean === 'checked_in') bg-green-100 text-green-800
                                                @elseif($statusClean === 'completed') bg-gray-100 text-gray-800
                                                @elseif($statusClean === 'cancelled') bg-red-100 text-red-800
                                                @else bg-blue-100 text-blue-800 @endif">
                                                {{ ucfirst(str_replace('_', ' ', $appointment->status)) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            @if(in_array($statusClean, ['confirmed', 'scheduled']))
                                                <form action="{{ route('patient.checkin.process', $appointment->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" 
                                                            style="background-color: #16a34a !important; color: #ffffff !important;" 
                                                            class="inline-flex items-center gap-1.5 px-4 py-2 font-extrabold text-xs rounded-lg uppercase tracking-wider shadow-md hover:bg-green-700 transition-all">
                                                        📍 Confirm Digital Check-In
                                                    </button>
                                                </form>
                                            @elseif($statusClean === 'checked_in')
                                                <span class="text-xs text-green-600 font-bold">✓ Checked In</span>
                                            @else
                                                <span class="text-xs text-gray-400">N/A</span>
                                            @endif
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
</x-app-layout>