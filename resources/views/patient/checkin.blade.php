<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-2xl text-slate-900">
            {{ __('Digital Appointment Check-In') }}
        </h2>
    </x-slot>

    <div class="py-10" style="background-color: #f1f5f9; min-height: 100vh;">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Flash Alerts -->
            @if(session('success'))
                <div style="background-color: #166534; color: #ffffff !important; padding: 16px; border-radius: 8px; font-weight: 800; font-size: 16px; border: 2px solid #14532d;">
                    ✅ {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div style="background-color: #991b1b; color: #ffffff !important; padding: 16px; border-radius: 8px; font-weight: 800; font-size: 16px; border: 2px solid #7f1d1d;">
                    ⚠️ {{ session('error') }}
                </div>
            @endif

            <!-- Main Check-In Card -->
            <div style="background-color: #ffffff; padding: 28px; border-radius: 12px; border: 2px solid #cbd5e1; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                <div style="border-bottom: 2px solid #e2e8f0; padding-bottom: 14px; margin-bottom: 20px;">
                    <h3 style="font-size: 20px; font-weight: 900; color: #0f172a; margin: 0;">Today's Scheduled Visits</h3>
                    <p style="font-size: 14px; font-weight: 600; color: #64748b; margin-top: 4px;">Virtually check in when you arrive at the clinic to get your live queue number.</p>
                </div>

                @if($appointments->isEmpty())
                    <div style="padding: 36px; text-align: center; background-color: #f8fafc; border-radius: 8px; border: 2px dashed #94a3b8;">
                        <span style="font-size: 36px; display: block; margin-bottom: 8px;">📅</span>
                        <p style="font-size: 16px; font-weight: 800; color: #334155; margin: 0;">No appointments scheduled for today.</p>
                        <p style="font-size: 13px; font-weight: 600; color: #64748b; margin-top: 4px;">Please check back on the day of your booked visit.</p>
                    </div>
                @else
                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        @foreach($appointments as $appointment)
                            <div style="border: 2px solid #e2e8f0; border-radius: 10px; padding: 20px; background-color: #ffffff; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px;">
                                
                                <div>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span style="font-size: 18px; font-weight: 900; color: #0f172a;">
                                            👨‍⚕️ Dr. {{ $appointment->doctor->name ?? 'Assigned Doctor' }}
                                        </span>
                                        <span style="background-color: #e2e8f0; color: #334155; font-weight: 800; font-size: 12px; padding: 4px 10px; border-radius: 6px;">
                                            ⏰ {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('g:i A') }}
                                        </span>
                                    </div>

                                    @if($appointment->reason)
                                        <p style="font-size: 13px; font-weight: 700; color: #475569; margin-top: 6px;">
                                            Reason: "{{ $appointment->reason }}"
                                        </p>
                                    @endif
                                </div>

                                <div>
                                    @if($appointment->status === 'checked_in' && $appointment->queue)
                                        <!-- Checked-In Badge & Ticket Display -->
                                        <div style="background-color: #dcfce7; border: 2px solid #86efac; padding: 12px 20px; border-radius: 8px; text-align: center;">
                                            <span style="font-size: 11px; font-weight: 900; color: #15803d; text-transform: uppercase;">Checked In</span>
                                            <div style="font-size: 24px; font-weight: 900; color: #166534;">
                                                Ticket #{{ $appointment->queue->ticket_number }}
                                            </div>
                                        </div>
                                    @else
                                        <!-- Check-In Action Button -->
                                        <form action="{{ route('patient.checkin.process', $appointment->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" style="background-color: #1d4ed8; color: #ffffff !important; font-weight: 900; font-size: 15px; padding: 12px 24px; border-radius: 8px; border: none; cursor: pointer; box-shadow: 0 4px 6px rgba(29, 78, 216, 0.3); text-transform: uppercase;">
                                                📲 Check-In Now
                                            </button>
                                        </form>
                                    @endif
                                </div>

                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>