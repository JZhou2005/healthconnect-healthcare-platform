@php
    $availableDoctors = $availableDoctors ?? collect();
    $activeTicket = $activeTicket ?? null;
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            {{ __('Patient Portal') }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Success Notification -->
            @if (session('status'))
                <div class="p-4 bg-emerald-600 text-white font-bold rounded-xl shadow-md flex items-center gap-3">
                    <span class="text-xl">✅</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <!-- Error Notification -->
            @if (session('error'))
                <div class="p-4 bg-rose-600 text-white font-bold rounded-xl shadow-md flex items-center gap-3">
                    <span class="text-xl">⚠️</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <!-- Dashboard Card -->
            <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200 p-6 sm:p-8">
                
                <div class="mb-6">
                    <h3 class="text-xl font-bold text-slate-800">Welcome back, {{ Auth::user()->name }}!</h3>
                    <p class="text-sm text-slate-500">Here is your live active queue ticket and booking console.</p>
                </div>

                <!-- ACTIVE QUEUE TICKET DISPLAY (Shown if user has a ticket today) -->
                @if (!empty($activeTicket))
                    <div class="mb-8 p-6 bg-slate-50 border border-slate-200 rounded-xl text-center">
                        <h4 class="text-xs font-bold tracking-wider text-slate-400 uppercase mb-4">My Active Queue Ticket</h4>
                        
                        <div class="bg-white inline-block px-8 py-5 rounded-xl border border-slate-200 shadow-sm">
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Your Ticket Number</span>
                            <span class="block text-4xl font-extrabold text-slate-900 tracking-tight mb-2">{{ $activeTicket->ticket_number }}</span>
                            <span class="inline-block px-3 py-1 text-xs font-extrabold tracking-wider uppercase rounded-full {{ $activeTicket->status === 'in_consultation' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ str_replace('_', ' ', $activeTicket->status) }}
                            </span>
                        </div>

                        <p class="text-sm text-slate-600 mt-4">
                            Assigned Doctor: <span class="font-bold text-slate-800">Dr. {{ $activeTicket->doctor->name ?? 'N/A' }}</span>
                        </p>
                    </div>
                @endif

                <!-- BOOK CONSULTATION FORM -->
                <div class="border-t border-slate-100 pt-6">
                    <h4 class="text-lg font-bold text-slate-800">Book Consultation Ticket</h4>
                    <p class="text-xs text-slate-500 mb-6">Select doctor and reason to enter live queue.</p>

                    <form action="{{ route('patient.appointments.store') }}" method="POST">
                        @csrf

                        <!-- Filtered Doctor Dropdown -->
                        <div class="mb-4">
                            <label for="doctor_id" class="block text-sm font-bold text-slate-700 mb-2">
                                Select Doctor
                            </label>
                            
                            <select name="doctor_id" id="doctor_id" required 
                                class="w-full rounded-lg border-slate-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-slate-800 py-2.5">
                                
                                @if($availableDoctors->isNotEmpty())
                                    <option value="" disabled selected>-- Select an Available Doctor --</option>
                                    @foreach($availableDoctors as $doctor)
                                        <option value="{{ $doctor->id }}">
                                            👨‍⚕️ Dr. {{ $doctor->name }}
                                        </option>
                                    @endforeach
                                @else
                                    <option value="" disabled selected>⚠️ No doctors are currently available (All on break)</option>
                                @endif
                            </select>

                            @if($availableDoctors->isEmpty())
                                <p class="text-xs text-rose-600 font-bold mt-2">
                                    ☕ All doctors are currently away or on break. Please refresh in a few minutes.
                                </p>
                            @endif
                        </div>

                        <!-- Reason Input -->
                        <div class="mb-6">
                            <label for="reason" class="block text-sm font-bold text-slate-700 mb-2">
                                Reason for Visit (Optional)
                            </label>
                            <input type="text" name="reason" id="reason" 
                                placeholder="e.g. Regular Checkup, Fever, Cough" 
                                class="w-full rounded-lg border-slate-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-slate-800 py-2.5">
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" 
                            @if($availableDoctors->isEmpty()) disabled @endif
                            class="w-full font-bold py-3.5 px-4 rounded-xl text-white shadow-md transition-all flex items-center justify-center gap-2
                            {{ $availableDoctors->isEmpty() ? 'bg-slate-300 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700 active:scale-[0.99]' }}">
                            🎫 GET QUEUE TICKET NOW
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>