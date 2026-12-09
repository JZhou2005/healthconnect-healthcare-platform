<x-app-layout>
    <div class="py-8 bg-slate-50 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Title & Top Right Action Header -->
            <div class="flex items-center justify-between">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-slate-900">
                    My Scheduled Appointments
                </h1>
                
                <a href="{{ route('appointments.create') }}" class="py-2.5 px-5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm rounded-xl shadow-md transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    Book New Appointment
                </a>
            </div>

            <!-- Flash Success Alert -->
            @if(session('status') || session('success'))
            <div class="flex items-center gap-3 p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 shadow-sm">
                <div class="flex-shrink-0 p-1.5 bg-emerald-500 text-white rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div class="text-sm font-medium">
                    {{ session('status') ?? session('success') }}
                </div>
            </div>
            @endif

            <!-- Booking Records Table Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                <div class="p-4 px-6 bg-slate-800 text-white font-bold text-base flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    Booking Records
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-600 uppercase tracking-wider">
                                <th class="py-3.5 px-6">Booking ID</th>
                                <th class="py-3.5 px-6">Department</th>
                                <th class="py-3.5 px-6">Start Time</th>
                                <th class="py-3.5 px-6">End Time</th>
                                <th class="py-3.5 px-6">Status</th>
                                <th class="py-3.5 px-6 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                            @forelse($appointments ?? $bookings ?? [] as $booking)
                            @php
                                $startDateTime = (!empty($booking->appointment_date) && !empty($booking->appointment_time))
                                    ? \Carbon\Carbon::parse($booking->appointment_date . ' ' . $booking->appointment_time)
                                    : \Carbon\Carbon::parse($booking->start_time ?? $booking->created_at);
                                    
                                $endTimeRaw = $booking->end_time ?? $booking->slot->end_time ?? null;
                            @endphp
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-4 px-6 font-bold text-slate-900">
                                    #{{ $booking->id }}
                                </td>
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-cyan-100 text-cyan-800 border border-cyan-200">
                                        {{ $booking->doctor->department ?? $booking->department ?? 'General Practice' }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 font-medium text-slate-800">
                                    {{ $startDateTime->format('M d, Y - h:i A') }}
                                </td>
                                <td class="py-4 px-6 text-slate-600">
                                    @if($endTimeRaw)
                                        {{ \Carbon\Carbon::parse($endTimeRaw)->format('h:i A') }}
                                    @else
                                        {{ $startDateTime->copy()->addMinutes(30)->format('h:i A') }}
                                    @endif
                                </td>
                                <td class="py-4 px-6">
    @if(strtolower($booking->status) === 'cancelled')
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200">
            Cancelled
        </span>
    @else
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">
            {{ ucfirst($booking->status) }}
        </span>
    @endif

    {{-- Web Service Consumption: live queue status fetched from the
         Patient Check-In & Clinic Queue module's own API
         (GET /api/queue/status/{ticket_number}) via
         AppointmentBookingController::index(). Only appears once
         the patient has actually checked in and a Queue ticket
         exists for this appointment. --}}
    @if(!empty($booking->live_queue_status))
        <div class="mt-1.5 text-xs text-slate-500">
            <span class="font-semibold text-slate-700">
                Ticket #{{ $booking->live_queue_status['ticket_number'] }}
            </span>
            &middot; {{ ucfirst(str_replace('_', ' ', $booking->live_queue_status['queue_status'])) }}
            @if(!is_null($booking->live_queue_status['position_in_queue']))
                &middot; Position {{ $booking->live_queue_status['position_in_queue'] }}
                (~{{ $booking->live_queue_status['estimated_wait_minutes'] }} min)
            @endif
        </div>
    @endif
</td>

                                </td>
                                <td class="py-4 px-6 text-right space-x-2">
                                    @if(strtolower($booking->status) !== 'cancelled')
                                        <a href="{{ route('appointments.reschedule', $booking->id) }}" class="inline-block py-1.5 px-3 border border-amber-300 text-amber-700 hover:bg-amber-500 hover:text-white font-semibold text-xs rounded-lg transition-all">
                                            Reschedule
                                        </a>

                                        <form action="{{ route('appointments.cancel', $booking->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="py-1.5 px-3 border border-rose-300 text-rose-600 hover:bg-rose-600 hover:text-white font-semibold text-xs rounded-lg transition-all cursor-pointer">
                                                Cancel Booking
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400 font-medium">No action available</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-slate-400 font-medium">
                                    You have no scheduled appointment bookings yet.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>