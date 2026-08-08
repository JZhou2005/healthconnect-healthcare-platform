<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-2xl text-slate-900 leading-tight">
            {{ __('Doctor Console — Queue Management') }}
        </h2>
    </x-slot>

    <div class="py-10 bg-slate-100 min-h-screen" 
         x-data="{ showTransferModal: false }"
         x-init="
            if (typeof window.Echo !== 'undefined') {
                window.Echo.channel('queue-updates')
                    .listen('.QueueUpdated', (e) => {
                        window.location.reload();
                    });
            }
         ">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Flash Alerts -->
            @if(session('success'))
                <div class="bg-emerald-800 text-white p-4 rounded-lg font-extrabold text-base border-2 border-emerald-900 shadow-md flex items-center gap-2">
                    <span>✅</span> <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="bg-red-800 text-white p-4 rounded-lg font-extrabold text-base border-2 border-red-900 shadow-md flex items-center gap-2">
                    <span>⚠️</span> <span>{{ session('error') }}</span>
                </div>
            @endif

            <!-- Availability Toggle Status Banner -->
            <div class="bg-white border-2 border-slate-300 rounded-xl p-5 shadow-sm mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    @if(Auth::user()->is_available)
                        <span class="relative flex h-4 w-4 shrink-0">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-4 w-4 bg-emerald-500"></span>
                        </span>
                        <div>
                            <h4 class="text-base font-extrabold text-slate-900 m-0">
                                Current Status: <span class="text-emerald-600 font-black uppercase">AVAILABLE</span>
                            </h4>
                            <p class="text-xs sm:text-sm font-semibold text-slate-500 mt-0.5">
                                Patients can currently book tickets for your room.
                            </p>
                        </div>
                    @else
                        <span class="inline-flex rounded-full h-4 w-4 bg-rose-500 shrink-0"></span>
                        <div>
                            <h4 class="text-base font-extrabold text-slate-900 m-0">
                                Current Status: <span class="text-red-600 font-black uppercase">ON BREAK / OFFLINE</span>
                            </h4>
                            <p class="text-xs sm:text-sm font-semibold text-slate-500 mt-0.5">
                                Ticket booking for your room is temporarily paused.
                            </p>
                        </div>
                    @endif
                </div>

                <form action="{{ route('doctor.toggle-availability') }}" method="POST" class="w-full sm:w-auto">
                    @csrf
                    @if(Auth::user()->is_available)
                        <button type="submit" 
                            class="w-full sm:w-auto bg-amber-600 hover:bg-amber-700 text-white font-black text-sm uppercase px-6 py-3.5 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-2">
                            <span>☕</span> <span>GO ON BREAK</span>
                        </button>
                    @else
                        <button type="submit" 
                            class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white font-black text-sm uppercase px-6 py-3.5 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-2">
                            <span>🟢</span> <span>RESUME DUTY</span>
                        </button>
                    @endif
                </form>
            </div>

            <!-- Main Control Panel -->
            <div class="bg-white p-6 rounded-xl border-2 border-slate-300 shadow-md">
                
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b-2 border-slate-200 pb-4 mb-5 gap-4">
                    <div>
                        <h3 class="text-2xl font-black text-slate-900 m-0">Current Consultation</h3>
                        <p class="text-sm font-bold text-slate-600 mt-1">Manage active patient or call the next ticket in line.</p>
                    </div>
                    
                    @if(!$currentPatient)
                        <form action="{{ route('doctor.queue.callNext') }}" method="POST" class="w-full sm:w-auto">
                            @csrf
                            <button type="submit" class="w-full sm:w-auto bg-blue-700 hover:bg-blue-800 text-white font-black text-base px-7 py-3.5 rounded-lg border-none cursor-pointer flex items-center justify-center gap-2.5 shadow-lg hover:shadow-xl transition-all uppercase tracking-wide">
                                <span class="text-2xl">📢</span>
                                <span>CALL NEXT PATIENT</span>
                            </button>
                        </form>
                    @endif
                </div>

                @if($currentPatient)
                    <!-- Active Patient Serving Card -->
                    <div class="bg-blue-50 border-[3px] border-blue-500 p-6 rounded-xl shadow-inner">
                        
                        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
                            <div>
                                <span class="inline-block bg-blue-800 text-white font-black text-xs px-3.5 py-1.5 rounded-full uppercase tracking-wider">
                                    Currently Serving
                                </span>
                                
                                <div class="text-5xl sm:text-6xl font-black text-blue-900 leading-none my-3">
                                    {{ $currentPatient->ticket_number }}
                                </div>
                                
                                <div class="text-lg font-extrabold text-slate-900 mt-2">
                                    👤 Patient Name: <span class="text-blue-700 underline underline-offset-2">{{ $currentPatient->patient->name }}</span>
                                </div>
                                
                                <div class="text-sm font-extrabold text-slate-700 mt-1.5">
                                    ⏰ Called At: {{ \Carbon\Carbon::parse($currentPatient->called_at)->format('g:i A') }}
                                </div>

                                @if($currentPatient->appointment && $currentPatient->appointment->reason)
                                    <div class="text-sm font-extrabold text-slate-800 mt-2 bg-white p-3 rounded-md border border-blue-300 shadow-sm">
                                        📝 Reason for visit: "{{ $currentPatient->appointment->reason }}"
                                    </div>
                                @endif

                                <!-- Transfer Reason Alert Banner -->
                                @if($currentPatient->transfer_reason)
                                    <div class="text-sm font-extrabold text-amber-900 mt-2 bg-amber-100 p-3 rounded-md border border-amber-300 shadow-sm">
                                        ⚠️ <strong>Transferred Ticket Note:</strong> "{{ $currentPatient->transfer_reason }}"
                                    </div>
                                @endif
                            </div>

                            <!-- Doctor Action Buttons -->
                            <div class="flex gap-3 flex-wrap w-full lg:w-auto">
                                <form action="{{ route('doctor.queue.complete', $currentPatient->id) }}" method="POST" class="flex-1 sm:flex-none">
                                    @csrf
                                    <button type="submit" class="w-full bg-emerald-700 hover:bg-emerald-800 text-white font-black text-sm px-5 py-3.5 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all uppercase flex items-center justify-center gap-1">
                                        ✅ Complete
                                    </button>
                                </form>

                                <button type="button" @click="showTransferModal = true" class="flex-1 sm:flex-none bg-sky-600 hover:bg-sky-700 text-white font-black text-sm px-5 py-3.5 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all uppercase flex items-center justify-center gap-1">
                                    🔁 Transfer
                                </button>

                                <form action="{{ route('doctor.queue.skip', $currentPatient->id) }}" method="POST" class="flex-1 sm:flex-none">
                                    @csrf
                                    <button type="submit" class="w-full bg-amber-700 hover:bg-amber-800 text-white font-black text-sm px-5 py-3.5 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all uppercase flex items-center justify-center gap-1">
                                        ⏭️ Skip
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Doctor's Consultation Notes Box -->
                        <div class="mt-6 pt-6 border-t-2 border-blue-200">
                            <form action="{{ route('doctor.queue.saveNotes', $currentPatient->id) }}" method="POST">
                                @csrf
                                <label class="text-sm font-black text-blue-900 block mb-1.5 flex items-center gap-1">
                                    📋 Doctor's Consultation Notes
                                </label>
                                <textarea 
                                    name="notes" 
                                    rows="3" 
                                    class="w-full border-2 border-blue-300 rounded-lg p-3 text-sm font-semibold text-slate-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all outline-none" 
                                    placeholder="Enter clinical observations, diagnosis, or prescription notes for this patient..."
                                >{{ old('notes', $currentPatient->doctor_notes ?? '') }}</textarea>
                                
                                <div class="mt-2 text-right">
                                    <button type="submit" class="bg-blue-800 hover:bg-blue-900 text-white font-bold text-xs px-4.5 py-2 rounded-md shadow border-none cursor-pointer transition-all">
                                        💾 Save Notes
                                    </button>
                                </div>
                            </form>
                        </div>

                    </div>
                @else
                    <div class="p-8 text-center bg-slate-50 rounded-lg border-2 border-dashed border-slate-400">
                        <p class="text-base font-black text-slate-900 m-0">No active consultation at the moment.</p>
                        <p class="text-sm font-bold text-slate-600 mt-1.5 m-0">Click the blue <strong class="text-blue-700">"CALL NEXT PATIENT"</strong> button above to start serving the queue.</p>
                    </div>
                @endif
            </div>

            <!-- Bottom Grid: Waiting Line & Completed List -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <!-- Waiting List Card -->
                <div class="bg-white p-5 rounded-xl border-2 border-slate-300 shadow-sm">
                    <h4 class="text-lg font-black text-slate-900 mb-4 border-b-2 border-slate-100 pb-2.5">
                        ⌛ Waiting Line ({{ $waitingQueue->count() }})
                    </h4>
                    
                    @if($waitingQueue->isEmpty())
                        <p class="text-sm font-extrabold text-slate-500 italic">No patients currently waiting.</p>
                    @else
                        <div class="flex flex-col gap-3 max-h-[380px] overflow-y-auto pr-1">
                            @foreach($waitingQueue as $item)
                                <div class="flex flex-col gap-2 p-3 bg-slate-50 border-2 border-slate-200 rounded-lg hover:border-slate-300 transition-all">
                                    
                                    <!-- Ticket Top Info -->
                                    <div class="flex justify-between items-center">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xl font-black text-blue-700">{{ $item->ticket_number }}</span>
                                            <span class="text-base font-extrabold text-slate-900">{{ $item->patient->name }}</span>
                                            
                                            @if($item->is_delayed)
                                                <span class="text-[11px] font-black text-amber-800 bg-amber-100 px-2 py-0.5 rounded border border-amber-300">
                                                    ⏳ DELAYED
                                                </span>
                                            @endif
                                        </div>

                                        <span class="text-xs font-extrabold text-slate-700 bg-slate-200 px-2 py-1 rounded-md">
                                            {{ $item->created_at->format('g:i A') }}
                                        </span>
                                    </div>

                                    <!-- Status Action Controls -->
                                    <div class="flex justify-between items-center border-t border-dashed border-slate-300 pt-2 mt-1">
                                        
                                        <!-- Quick Status Update Form -->
                                        <form action="{{ route('doctor.queue.status', $item->id) }}" method="POST" class="inline-flex items-center">
                                            @csrf
                                            <select name="status" onchange="this.form.submit()" class="text-xs font-extrabold py-1 px-2.5 rounded-md border border-slate-300 bg-white text-slate-700 focus:ring-1 focus:ring-blue-500 cursor-pointer outline-none">
                                                <option value="waiting" {{ $item->status == 'waiting' ? 'selected' : '' }}>Waiting</option>
                                                <option value="arrived" {{ $item->status == 'arrived' ? 'selected' : '' }}>Arrived</option>
                                                <option value="skipped" {{ $item->status == 'skipped' ? 'selected' : '' }}>Skipped</option>
                                            </select>
                                        </form>

                                        <!-- Push Back Ticket Button -->
                                        <form action="{{ route('doctor.queue.pushBack', $item->id) }}" method="POST" class="inline-flex items-center">
                                            @csrf
                                            <input type="hidden" name="slots" value="3">
                                            <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white font-extrabold text-xs px-2.5 py-1.5 rounded-md border-none cursor-pointer shadow-sm transition-all flex items-center gap-1" title="Push back ticket position by 3 slots">
                                                ⏬ Push Back (+3)
                                            </button>
                                        </form>

                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Completed List Card -->
                <div class="bg-white p-5 rounded-xl border-2 border-slate-300 shadow-sm">
                    <h4 class="text-lg font-black text-slate-900 mb-4 border-b-2 border-slate-100 pb-2.5">
                        🎉 Completed Today ({{ $completedQueue->count() }})
                    </h4>

                    @if($completedQueue->isEmpty())
                        <p class="text-sm font-extrabold text-slate-500 italic">No consultations completed today yet.</p>
                    @else
                        <div class="flex flex-col gap-2.5 max-h-[380px] overflow-y-auto pr-1">
                            @foreach($completedQueue as $item)
                                <div class="flex justify-between items-center p-3 bg-emerald-50 border-2 border-emerald-200 rounded-lg">
                                    <div class="flex items-center gap-2.5">
                                        <span class="text-xl font-black text-emerald-700">{{ $item->ticket_number }}</span>
                                        <span class="text-base font-extrabold text-slate-900">{{ $item->patient->name }}</span>
                                    </div>
                                    <span class="text-xs font-black text-emerald-800 bg-emerald-100 px-3 py-1.5 rounded-md">
                                        DONE
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

        </div>

        <!-- Transfer Ticket Modal -->
        @if($currentPatient)
            <div x-show="showTransferModal" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 z-50 overflow-y-auto" 
                 style="display: none;"
                 x-cloak>
                
                <!-- Backdrop -->
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showTransferModal = false"></div>

                <div class="relative min-h-screen flex items-center justify-center p-4">
                    <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border-2 border-slate-300 space-y-4 z-10">
                        <div class="flex justify-between items-center pb-3 border-b border-slate-200">
                            <h3 class="text-lg font-black text-slate-900 m-0">
                                🔁 Transfer Ticket #{{ $currentPatient->ticket_number }}
                            </h3>
                            <button @click="showTransferModal = false" class="text-2xl font-black text-slate-500 hover:text-slate-800 border-none bg-transparent cursor-pointer">&times;</button>
                        </div>

                        <form action="{{ route('doctor.queue.transfer', $currentPatient->id) }}" method="POST" class="space-y-4">
                            @csrf
                            
                            <div>
                                <label class="text-sm font-extrabold text-slate-700 block mb-1">
                                    Select Target Doctor / Specialist:
                                </label>
                                <select name="target_doctor_id" required class="w-full border border-slate-300 rounded-lg p-2.5 font-bold text-slate-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                                    <option value="">-- Choose Doctor --</option>
                                    @foreach($otherDoctors ?? [] as $doc)
                                        <option value="{{ $doc->id }}">Dr. {{ $doc->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-extrabold text-slate-700 block mb-1">
                                    Transfer Reason (Optional):
                                </label>
                                <input type="text" name="reason" placeholder="e.g. Referred for X-Ray / Lab test" class="w-full border border-slate-300 rounded-lg p-2.5 text-sm text-slate-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                            </div>

                            <div class="flex justify-end gap-3 pt-3 border-t border-slate-200">
                                <button type="button" @click="showTransferModal = false" class="bg-slate-500 hover:bg-slate-600 text-white px-4 py-2 rounded-lg font-extrabold text-sm border-none cursor-pointer transition-all">
                                    Cancel
                                </button>
                                <button type="submit" class="bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 rounded-lg font-extrabold text-sm border-none cursor-pointer transition-all">
                                    Confirm Transfer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>