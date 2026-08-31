<x-app-layout>
    <div class="py-8 bg-slate-50 min-h-screen">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">Reschedule Booking #{{ $appointment->id }}</h1>
                    <p class="text-sm text-slate-500">Doctor: {{ $appointment->doctor->name ?? 'Assigned Doctor' }}</p>
                </div>
                <a href="{{ route('appointments.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                    &larr; Back to My Bookings
                </a>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                <form action="{{ route('appointments.updateReschedule', $appointment->id) }}" method="POST">
                    @csrf
                    @method('PATCH')

                    <label class="block text-sm font-bold text-slate-700 mb-2">Select a New Available Time Slot</label>
                    
                    <select name="slot_id" class="w-full border-slate-300 rounded-xl shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500 mb-6" required>
                        <option value="">-- Choose New Date & Time Slot --</option>
                        @foreach($availableSlots as $slot)
                            @php
                                $slotDate = $slot->slot_date ?? $slot->appointment_date ?? $slot->date ?? null;
                                $rawStart = $slot->start_time;

                                if ($slotDate && !str_contains($rawStart, '-')) {
                                    $displayDateTime = \Carbon\Carbon::parse($slotDate . ' ' . $rawStart);
                                } else {
                                    $displayDateTime = \Carbon\Carbon::parse($rawStart);
                                }
                            @endphp
                            <option value="{{ $slot->id }}">
                                {{ $displayDateTime->format('M d, Y | h:i A') }}
                                @if(!empty($slot->end_time))
                                    - {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}
                                @endif
                            </option>
                        @endforeach
                    </select>

                    <div class="flex justify-end gap-3">
                        <a href="{{ route('appointments.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold">
                            Cancel
                        </a>
                        <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-sm font-semibold shadow-md">
                            Confirm Reschedule
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>