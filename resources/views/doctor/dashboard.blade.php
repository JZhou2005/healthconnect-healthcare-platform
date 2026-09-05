<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-2xl text-slate-900 leading-tight">
            {{ __('Doctor Console — Queue Management') }}
        </h2>
    </x-slot>

    <div class="py-10 bg-slate-100 min-h-screen" 
     x-data="{ showTransferModal: false }">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Flash Alerts -->
            @if(session('success'))
                <div class="p-4 rounded-lg font-extrabold text-base border-2 shadow-md flex items-center gap-2"
                     style="background-color: #065f46 !important; color: #ffffff !important; border-color: #047857 !important;">
                    <span>✅</span> <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="p-4 rounded-lg font-extrabold text-base border-2 shadow-md flex items-center gap-2"
                     style="background-color: #991b1b !important; color: #ffffff !important; border-color: #b91c1c !important;">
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
                                Current Status: <span class="font-black uppercase" style="color: #059669 !important;">AVAILABLE</span>
                            </h4>
                            <p class="text-xs sm:text-sm font-semibold text-slate-600 mt-0.5">
                                Patients can currently book tickets for your room.
                            </p>
                        </div>
                    @else
                        <span class="inline-flex rounded-full h-4 w-4 shrink-0" style="background-color: #f43f5e;"></span>
                        <div>
                            <h4 class="text-base font-extrabold text-slate-900 m-0">
                                Current Status: <span class="font-black uppercase" style="color: #dc2626 !important;">ON BREAK / OFFLINE</span>
                            </h4>
                            <p class="text-xs sm:text-sm font-semibold text-slate-600 mt-0.5">
                                Ticket booking for your room is temporarily paused.
                            </p>
                        </div>
                    @endif
                </div>

                <form action="{{ route('doctor.toggle-availability') }}" method="POST" class="w-full sm:w-auto">
                    @csrf
                    @if(Auth::user()->is_available)
                        <button type="submit" 
                            style="background-color: #d97706 !important; color: #ffffff !important;"
                            class="w-full sm:w-auto font-black text-sm uppercase px-6 py-3.5 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-2">
                            <span>☕</span> <span>GO ON BREAK</span>
                        </button>
                    @else
                        <button type="submit" 
                            style="background-color: #059669 !important; color: #ffffff !important;"
                            class="w-full sm:w-auto font-black text-sm uppercase px-6 py-3.5 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-2">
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
                            <button type="submit" 
                                style="background-color: #1d4ed8 !important; color: #ffffff !important;"
                                class="w-full sm:w-auto font-black text-base px-7 py-3.5 rounded-lg border-none cursor-pointer flex items-center justify-center gap-2.5 shadow-lg hover:shadow-xl transition-all uppercase tracking-wide">
                                <span class="text-2xl">📢</span>
                                <span>CALL NEXT PATIENT</span>
                            </button>
                        </form>
                    @endif
                </div>

                @if($currentPatient)
                    <!-- Active Patient Serving Card -->
                    <div class="p-6 rounded-xl shadow-inner border-2" style="background-color: #eff6ff !important; border-color: #3b82f6 !important;">
                        
                        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
                            <div>
                                <span class="inline-block font-black text-xs px-3.5 py-1.5 rounded-full uppercase tracking-wider" style="background-color: #1e3a8a !important; color: #ffffff !important;">
                                    Currently Serving
                                </span>
                                
                                <div class="text-5xl sm:text-6xl font-black leading-none my-3" style="color: #1e3a8a !important;">
                                    {{ $currentPatient->ticket_number }}
                                </div>
                                
                                <div class="text-lg font-extrabold text-slate-900 mt-2">
                                    👤 Patient Name: <span class="font-black text-blue-900 underline underline-offset-2">{{ $currentPatient->patient->name ?? $currentPatient->patient_name ?? 'Walk-In Patient' }}</span>
                                </div>
                                
                                <div class="text-sm font-extrabold text-slate-700 mt-1.5">
                                    ⏰ Called At: {{ \Carbon\Carbon::parse($currentPatient->called_at)->format('g:i A') }}
                                </div>

                                @if($currentPatient->appointment && $currentPatient->appointment->reason)
                                    📝 Reason for visit: "{{ $currentPatient->appointment->reason }}"
                                @elseif($currentPatient->reason)
                                    📝 Reason for visit: "{{ $currentPatient->reason }}"
                                @endif

                                <!-- Transfer Reason Alert Banner -->
                                @if($currentPatient->transfer_reason)
                                    <div class="text-sm font-extrabold mt-2 p-3 rounded-md border shadow-sm" style="background-color: #fef3c7 !important; border-color: #f59e0b !important; color: #78350f !important;">
                                        ⚠️ <strong>Transferred Ticket Note:</strong> "{{ $currentPatient->transfer_reason }}"
                                    </div>
                                @endif
                            </div>

                            <!-- Doctor Action Buttons -->
                            <div class="flex gap-3 flex-wrap w-full lg:w-auto">
                                <!-- 🩺 Consultation Log Button (First Button) -->
                                <a href="{{ route('encounters.create', ['patient_id' => $currentPatient->patient_id ?? '']) }}" 
                                   style="background-color: #2563eb !important; color: #ffffff !important;"
                                   class="flex-1 sm:flex-none font-black text-sm px-6 py-3.5 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all uppercase flex items-center justify-center gap-1.5 no-underline">
                                    🩺 Consultation Log
                                </a>

                                <!-- 📢 Re-Call Active Ticket Button -->
                                <form action="{{ route('doctor.queue.reCall', $currentPatient->id) }}" method="POST" class="flex-1 sm:flex-none">
                                    @csrf
                                    <button type="submit" 
                                        style="background-color: #7c3aed !important; color: #ffffff !important;"
                                        class="w-full font-black text-sm px-6 py-3.5 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all uppercase flex items-center justify-center gap-1.5">
                                        📢 Re-Call
                                    </button>
                                </form>

                                <form action="{{ route('doctor.queue.complete', $currentPatient->id) }}" method="POST" class="flex-1 sm:flex-none">
                                    @csrf
                                    <button type="submit" 
                                        style="background-color: #16a34a !important; color: #ffffff !important;"
                                        class="w-full font-black text-sm px-6 py-3.5 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all uppercase flex items-center justify-center gap-1.5">
                                        ✅ Complete
                                    </button>
                                </form>

                                <button type="button" @click="showTransferModal = true" 
                                    style="background-color: #0284c7 !important; color: #ffffff !important;"
                                    class="flex-1 sm:flex-none font-black text-sm px-6 py-3.5 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all uppercase flex items-center justify-center gap-1.5">
                                    🔁 Transfer
                                </button>
                            </div>
                        </div>

                        <!-- Doctor's Consultation Notes Box -->
                        <div class="mt-6 pt-6 border-t-2" style="border-color: #bfdbfe !important;">
                            <form action="{{ route('doctor.queue.saveNotes', $currentPatient->id) }}" method="POST">
                                @csrf
                                <label class="text-sm font-black text-blue-950 block mb-1.5 flex items-center gap-1">
                                    📋 Doctor's Consultation Notes
                                </label>
                                <textarea 
                                    name="notes" 
                                    rows="3" 
                                    class="w-full border-2 rounded-lg p-3 text-sm font-semibold text-slate-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all outline-none" 
                                    style="background-color: #ffffff !important; border-color: #93c5fd !important; color: #0f172a !important;"
                                    placeholder="Enter clinical observations, diagnosis, or prescription notes for this patient..."
                                >{{ old('notes', $currentPatient->doctor_notes ?? '') }}</textarea>
                                
                                <div class="mt-2 text-right">
                                    <button type="submit" 
                                        style="background-color: #1d4ed8 !important; color: #ffffff !important;"
                                        class="font-extrabold text-xs px-5 py-2.5 rounded-md shadow border-none cursor-pointer transition-all">
                                        💾 Save Notes
                                    </button>
                                </div>
                            </form>
                        </div>

                    </div>
                @else
                    <div class="p-8 text-center bg-slate-50 rounded-lg border-2 border-dashed border-slate-400">
                        <p class="text-base font-black text-slate-900 m-0">No active consultation at the moment.</p>
                        <p class="text-sm font-bold text-slate-600 mt-1.5 m-0">Click the blue <strong style="color: #1d4ed8;">"CALL NEXT PATIENT"</strong> button above to start serving the queue.</p>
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
                                            <span class="text-xl font-black text-blue-700">#{{ $item->ticket_number }}</span>
                                            <span class="text-base font-extrabold text-slate-900">{{ $item->patient->name ?? $item->patient_name ?? 'Walk-In Patient' }}</span>
                                            
                                            @if($item->is_delayed)
                                                <span class="text-[11px] font-black p-1 rounded border" style="background-color: #fef3c7 !important; color: #92400e !important; border-color: #fcd34d !important;">
                                                    ⏳ DELAYED
                                                </span>
                                            @endif
                                        </div>

                                        <span class="text-xs font-extrabold text-slate-700 bg-slate-200 px-2 py-1 rounded-md">
                                            {{ $item->created_at ? $item->created_at->format('g:i A') : '--:--' }}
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

                                        <!-- Waiting Line Action Buttons -->
                                        <div class="flex items-center gap-1.5">
                                            <!-- Quick Direct Skip Button -->
                                            <form action="{{ route('doctor.queue.status', $item->id) }}" method="POST" class="inline-flex items-center">
                                                @csrf
                                                <input type="hidden" name="status" value="skipped">
                                                <button type="submit" 
                                                    onclick="return confirm('Mark ticket #{{ $item->ticket_number }} as Skipped / No-Show?')" 
                                                    style="background-color: #dc2626 !important; color: #ffffff !important;"
                                                    class="font-extrabold text-xs px-2.5 py-1.5 rounded-md border-none cursor-pointer shadow-sm transition-all flex items-center gap-1" title="Skip ticket (No-Show)">
                                                    ⏭️ Skip
                                                </button>
                                            </form>

                                            <!-- Push Back Ticket Button -->
                                            <form action="{{ route('doctor.queue.pushBack', $item->id) }}" method="POST" class="inline-flex items-center">
                                                @csrf
                                                <input type="hidden" name="slots" value="3">
                                                <button type="submit" 
                                                    style="background-color: #d97706 !important; color: #ffffff !important;"
                                                    class="font-extrabold text-xs px-2.5 py-1.5 rounded-md border-none cursor-pointer shadow-sm transition-all flex items-center gap-1" title="Push back ticket position by 3 slots">
                                                    ⏬ Push Back (+3)
                                                </button>
                                            </form>
                                        </div>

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
                                <div class="flex justify-between items-center p-3 rounded-lg border-2" style="background-color: #ecfdf5 !important; border-color: #a7f3d0 !important;">
                                    <div class="flex items-center gap-2.5">
                                        <span class="text-xl font-black text-emerald-800">#{{ $item->ticket_number }}</span>
                                        <span class="text-base font-extrabold text-slate-900">{{ $item->patient->name ?? $item->patient_name ?? 'Walk-In Patient' }}</span>
                                    </div>
                                    <span class="text-xs font-black px-3 py-1.5 rounded-md" style="background-color: #d1fae5 !important; color: #065f46 !important;">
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
                                        <option value="{{ $doc->id }}">{{ $doc->name }}</option>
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
                                <button type="submit" style="background-color: #0284c7 !important; color: #ffffff !important;" class="px-4 py-2 rounded-lg font-extrabold text-sm border-none cursor-pointer transition-all">
                                    Confirm Transfer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Real-Time Auto-Refresh Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let reloadTimer;

            function resetTimer() {
                clearTimeout(reloadTimer);
                reloadTimer = setTimeout(function () {
                    window.location.reload();
                }, 5000);
            }

            // Reset the 5-second countdown whenever the user types, clicks, or interacts
            ['keydown', 'input', 'mousemove', 'click', 'scroll'].forEach(function (evt) {
                document.addEventListener(evt, function () {
                    const activeEl = document.activeElement;
                    const isInteracting = activeEl && (
                        activeEl.tagName === 'INPUT' || 
                        activeEl.tagName === 'TEXTAREA' || 
                        activeEl.tagName === 'SELECT'
                    );

                    if (isInteracting) {
                        clearTimeout(reloadTimer);
                    } else {
                        resetTimer();
                    }
                }, true);
            });

            resetTimer();
        });
    </script>
</x-app-layout>