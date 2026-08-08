<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-2xl" style="color: #0f172a !important;">
            {{ __('Doctor Console — Queue Management') }}
        </h2>
    </x-slot>

    <div class="py-10" style="background-color: #f1f5f9; min-height: 100vh;">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Flash Alerts -->
            @if(session('success'))
                <div style="background-color: #166534; color: #ffffff !important; padding: 16px; border-radius: 8px; font-weight: 800; font-size: 16px; border: 2px solid #14532d; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    ✅ {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div style="background-color: #991b1b; color: #ffffff !important; padding: 16px; border-radius: 8px; font-weight: 800; font-size: 16px; border: 2px solid #7f1d1d; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    ⚠️ {{ session('error') }}
                </div>
            @endif

            <!-- Availability Toggle Status Banner (High Contrast Fix) -->
            <div style="background-color: #ffffff; border: 2px solid #cbd5e1; border-radius: 12px; padding: 20px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);" class="mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    @if(Auth::user()->is_available)
                        <span class="relative flex h-4 w-4 shrink-0">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-4 w-4 bg-emerald-500"></span>
                        </span>
                        <div>
                            <h4 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">
                                Current Status: <span style="color: #16a34a; font-weight: 900; text-transform: uppercase;">AVAILABLE</span>
                            </h4>
                            <p style="font-size: 13px; font-weight: 600; color: #64748b; margin-top: 2px;">
                                Patients can currently book tickets for your room.
                            </p>
                        </div>
                    @else
                        <span class="inline-flex rounded-full h-4 w-4 bg-rose-500 shrink-0"></span>
                        <div>
                            <h4 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">
                                Current Status: <span style="color: #dc2626; font-weight: 900; text-transform: uppercase;">ON BREAK / OFFLINE</span>
                            </h4>
                            <p style="font-size: 13px; font-weight: 600; color: #64748b; margin-top: 2px;">
                                Ticket booking for your room is temporarily paused.
                            </p>
                        </div>
                    @endif
                </div>

                <form action="{{ route('doctor.toggle-availability') }}" method="POST" class="w-full sm:w-auto">
                    @csrf
                    @if(Auth::user()->is_available)
                        <button type="submit" 
                            style="background-color: #d97706; color: #ffffff !important; font-weight: 900; font-size: 15px; padding: 14px 24px; border-radius: 8px; border: none; cursor: pointer; box-shadow: 0 4px 6px rgba(217, 119, 6, 0.3); text-transform: uppercase; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%;">
                            <span>☕</span> <span style="color: #ffffff !important;">GO ON BREAK</span>
                        </button>
                    @else
                        <button type="submit" 
                            style="background-color: #16a34a; color: #ffffff !important; font-weight: 900; font-size: 15px; padding: 14px 24px; border-radius: 8px; border: none; cursor: pointer; box-shadow: 0 4px 6px rgba(22, 163, 74, 0.3); text-transform: uppercase; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%;">
                            <span>🟢</span> <span style="color: #ffffff !important;">RESUME DUTY</span>
                        </button>
                    @endif
                </form>
            </div>

            <!-- Main Control Panel -->
            <div style="background-color: #ffffff; padding: 24px; border-radius: 12px; border: 2px solid #cbd5e1; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e2e8f0; padding-bottom: 16px; margin-bottom: 20px;">
                    <div>
                        <h3 style="font-size: 22px; font-weight: 900; color: #0f172a; margin: 0;">Current Consultation</h3>
                        <p style="font-size: 14px; font-weight: 700; color: #475569; margin-top: 4px;">Manage active patient or call the next ticket in line.</p>
                    </div>
                    
                    @if(!$currentPatient)
                        <form action="{{ route('doctor.queue.callNext') }}" method="POST">
                            @csrf
                            <button type="submit" style="background-color: #1d4ed8; color: #ffffff !important; font-weight: 900; font-size: 16px; padding: 14px 28px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; gap: 10px; box-shadow: 0 4px 10px rgba(29, 78, 216, 0.4);">
                                <span style="font-size: 22px;">📢</span>
                                <span style="color: #ffffff !important; text-transform: uppercase; letter-spacing: 0.5px;">CALL NEXT PATIENT</span>
                            </button>
                        </form>
                    @endif
                </div>

                @if($currentPatient)
                    <!-- Active Patient Serving Card -->
                    <div style="background-color: #eff6ff; border: 3px solid #3b82f6; padding: 24px; border-radius: 12px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 20px;">
                        <div>
                            <span style="background-color: #1e40af; color: #ffffff !important; font-weight: 900; font-size: 12px; padding: 6px 14px; border-radius: 20px; text-transform: uppercase; letter-spacing: 1px;">
                                Currently Serving
                            </span>
                            
                            <div style="font-size: 56px; font-weight: 900; color: #1e3a8a; line-height: 1.1; margin: 12px 0;">
                                {{ $currentPatient->ticket_number }}
                            </div>
                            
                            <div style="font-size: 18px; font-weight: 800; color: #0f172a; margin-top: 8px;">
                                👤 Patient Name: <span style="color: #1d4ed8; text-decoration: underline;">{{ $currentPatient->patient->name }}</span>
                            </div>
                            
                            <div style="font-size: 14px; font-weight: 800; color: #334155; margin-top: 6px;">
                                ⏰ Called At: {{ \Carbon\Carbon::parse($currentPatient->called_at)->format('g:i A') }}
                            </div>

                            @if($currentPatient->appointment && $currentPatient->appointment->reason)
                                <div style="font-size: 14px; font-weight: 800; color: #1e293b; margin-top: 8px; background-color: #ffffff; padding: 8px 14px; border-radius: 6px; border: 1px solid #93c5fd;">
                                    📝 Reason for visit: "{{ $currentPatient->appointment->reason }}"
                                </div>
                            @endif
                        </div>

                        <!-- Doctor Action Buttons (When Patient Called) -->
                        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                            <form action="{{ route('doctor.queue.complete', $currentPatient->id) }}" method="POST">
                                @csrf
                                <button type="submit" style="background-color: #15803d; color: #ffffff !important; font-weight: 900; font-size: 15px; padding: 14px 22px; border-radius: 8px; border: none; cursor: pointer; box-shadow: 0 4px 6px rgba(21, 128, 61, 0.3); text-transform: uppercase;">
                                    ✅ Mark Complete
                                </button>
                            </form>

                            <form action="{{ route('doctor.queue.skip', $currentPatient->id) }}" method="POST">
                                @csrf
                                <button type="submit" style="background-color: #b45309; color: #ffffff !important; font-weight: 900; font-size: 15px; padding: 14px 22px; border-radius: 8px; border: none; cursor: pointer; box-shadow: 0 4px 6px rgba(180, 83, 9, 0.3); text-transform: uppercase;">
                                    ⏭️ Skip Patient
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <div style="padding: 30px; text-align: center; background-color: #f8fafc; border-radius: 8px; border: 2px dashed #94a3b8;">
                        <p style="font-size: 16px; font-weight: 900; color: #0f172a; margin: 0;">No active consultation at the moment.</p>
                        <p style="font-size: 14px; font-weight: 700; color: #475569; margin-top: 6px;">Click the blue <strong style="color: #1d4ed8;">"CALL NEXT PATIENT"</strong> button above to start serving the queue.</p>
                    </div>
                @endif
            </div>

            <!-- Bottom Grid: Waiting Line & Completed List -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px;">

                <!-- Waiting List Card -->
                <div style="background-color: #ffffff; padding: 22px; border-radius: 12px; border: 2px solid #cbd5e1; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                    <h4 style="font-size: 18px; font-weight: 900; color: #0f172a; margin-bottom: 16px; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px;">
                        ⌛ Waiting Line ({{ $waitingQueue->count() }})
                    </h4>
                    
                    @if($waitingQueue->isEmpty())
                        <p style="font-size: 14px; font-weight: 800; color: #64748b; font-style: italic;">No patients currently waiting.</p>
                    @else
                        <div style="display: flex; flex-direction: column; gap: 10px; max-height: 300px; overflow-y: auto;">
                            @foreach($waitingQueue as $item)
                                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background-color: #f8fafc; border: 2px solid #e2e8f0; border-radius: 8px;">
                                    <div>
                                        <span style="font-size: 20px; font-weight: 900; color: #1d4ed8;">{{ $item->ticket_number }}</span>
                                        <span style="font-size: 16px; font-weight: 800; color: #0f172a; margin-left: 10px;">{{ $item->patient->name }}</span>
                                    </div>
                                    <span style="font-size: 12px; font-weight: 800; color: #334155; background-color: #e2e8f0; padding: 6px 10px; border-radius: 6px;">
                                        {{ $item->created_at->format('g:i A') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Completed List Card -->
                <div style="background-color: #ffffff; padding: 22px; border-radius: 12px; border: 2px solid #cbd5e1; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                    <h4 style="font-size: 18px; font-weight: 900; color: #0f172a; margin-bottom: 16px; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px;">
                        🎉 Completed Today ({{ $completedQueue->count() }})
                    </h4>

                    @if($completedQueue->isEmpty())
                        <p style="font-size: 14px; font-weight: 800; color: #64748b; font-style: italic;">No consultations completed today yet.</p>
                    @else
                        <div style="display: flex; flex-direction: column; gap: 10px; max-height: 300px; overflow-y: auto;">
                            @foreach($completedQueue as $item)
                                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background-color: #f0fdf4; border: 2px solid #bbf7d0; border-radius: 8px;">
                                    <div>
                                        <span style="font-size: 20px; font-weight: 900; color: #15803d;">{{ $item->ticket_number }}</span>
                                        <span style="font-size: 16px; font-weight: 800; color: #0f172a; margin-left: 10px;">{{ $item->patient->name }}</span>
                                    </div>
                                    <span style="font-size: 13px; font-weight: 900; color: #15803d; background-color: #dcfce7; padding: 6px 12px; border-radius: 6px;">
                                        DONE
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

        </div>
    </div>
</x-app-layout>