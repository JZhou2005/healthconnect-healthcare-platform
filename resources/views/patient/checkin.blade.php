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

            <!-- Active Queue Ticket Banner (If Checked-In Today) -->
            @if($activeQueue)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border-l-4 border-indigo-600 p-6">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center">
                        <div>
                            <span class="px-3 py-1 text-xs font-semibold uppercase tracking-wider text-indigo-800 bg-indigo-100 rounded-full">
                                Active Ticket Issued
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
                    @else
                        <div class="mt-4 text-sm text-gray-500 flex items-center gap-2">
                            <span>⏳</span> Please remain in the waiting area. Your ticket status will update automatically when called.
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
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            {{ \Illuminate\Support\Str::startsWith($appointment->doctor->name ?? '', 'Dr.') ? $appointment->doctor->name : 'Dr. ' . ($appointment->doctor->name ?? 'Assigned') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium
                                                @if($appointment->status === 'checked_in') bg-green-100 text-green-800
                                                @elseif($appointment->status === 'completed') bg-gray-100 text-gray-800
                                                @elseif($appointment->status === 'cancelled') bg-red-100 text-red-800
                                                @else bg-blue-100 text-blue-800 @endif">
                                                {{ ucfirst(str_replace('_', ' ', $appointment->status)) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            @if($appointment->status === 'confirmed')
                                                <form action="{{ route('patient.checkin.process', $appointment->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-extrabold text-xs rounded-lg uppercase tracking-wider shadow-md hover:shadow-lg transition-all duration-150 transform active:scale-95">
                                                        📍 Confirm Arrival / Check-In
                                                    </button>
                                                </form>
                                            @elseif($appointment->status === 'checked_in')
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