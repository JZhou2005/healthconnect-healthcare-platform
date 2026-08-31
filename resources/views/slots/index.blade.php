<x-app-layout>
    <div class="py-8 bg-slate-100 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- High-Contrast Header Console Banner -->
            <div class="rounded-2xl p-6 md:p-8 shadow-xl text-white flex flex-col md:flex-row md:items-center md:justify-between gap-6 border border-slate-800"
                 style="background-color: #0f172a; color: #ffffff;">
                <div>
                    <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider mb-2" style="color: #38bdf8;">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Provider Schedule Console
                    </div>
                    <h1 class="text-2xl md:text-3xl font-black tracking-tight" style="color: #ffffff;">
                        Doctor Schedule & Slot Management
                    </h1>
                    <p class="text-sm mt-1 font-medium" style="color: #94a3b8;">
                        Configure available consultation time blocks for patient bookings.
                    </p>
                </div>

                <!-- Stats & Action Button Row -->
                <div class="flex items-center gap-4 self-start md:self-auto">
                    <!-- Active Slots Card -->
                    <div class="rounded-xl px-5 py-3 flex items-center gap-3 shadow-md border"
                         style="background-color: #1e293b; border-color: #334155; color: #ffffff;">
                        <div class="p-2 rounded-lg" style="background-color: #2563eb;">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <span class="block text-[10px] font-black uppercase tracking-wider" style="color: #93c5fd;">Active Slots</span>
                            <span class="text-2xl font-black leading-none" style="color: #ffffff;">{{ count($slots ?? []) }}</span>
                        </div>
                    </div>

                    <!-- Create Slot Primary Action -->
                    <button onclick="toggleSlotModal()" type="button" 
                            class="font-black text-sm px-5 py-3.5 rounded-xl shadow-lg transition-all transform active:scale-95 flex items-center gap-2 cursor-pointer border-0"
                            style="background-color: #10b981; color: #022c22;">
                        <svg class="w-5 h-5 stroke-[3]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                         Create Slot
                    </button>
                </div>
            </div>

            <!-- Flash Success Alert -->
            @if(session('status') || session('success'))
            <div class="flex items-center gap-3 p-4 rounded-xl border-2 shadow-sm" style="background-color: #ecfdf5; border-color: #10b981; color: #064e3b;">
                <div class="flex-shrink-0 p-1.5 rounded-lg text-white" style="background-color: #059669;">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div class="text-sm font-bold">
                    {{ session('status') ?? session('success') }}
                </div>
            </div>
            @endif

            <!-- Flash Error Alert -->
            @if(session('error'))
            <div class="flex items-center gap-3 p-4 rounded-xl border-2 shadow-sm" style="background-color: #fef2f2; border-color: #ef4444; color: #991b1b;">
                <div class="flex-shrink-0 p-1.5 rounded-lg text-white" style="background-color: #dc2626;">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div class="text-sm font-bold">
                    {{ session('error') }}
                </div>
            </div>
            @endif

            <!-- Full Width Slots Data Table Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-5 px-6 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        <h2 class="font-black text-slate-900 text-base">Available Provider Slots</h2>
                    </div>
                    <span class="text-xs font-bold text-slate-700 bg-slate-200 px-3 py-1 rounded-full">Live Listings</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-100 border-b border-slate-200 text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                                <th class="py-4 px-6">Department</th>
                                <th class="py-4 px-6">Start Time</th>
                                <th class="py-4 px-6">End Time</th>
                                <th class="py-4 px-6">Status</th>
                                <th class="py-4 px-6 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 text-sm text-slate-800">
                            @forelse($slots as $slot)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-4 px-6 font-bold text-slate-900">
                                    <span class="inline-flex items-center px-3 py-1 rounded-md text-xs font-bold bg-blue-100 text-blue-900 border border-blue-300">
                                        {{ $slot->department }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 font-semibold text-slate-800">
                                    {{ \Carbon\Carbon::parse($slot->start_time)->format('M d, Y h:i A') }}
                                </td>
                                <td class="py-4 px-6 font-semibold text-slate-800">
                                    {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}
                                </td>
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-900 border border-emerald-300">
                                        <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                                        {{ ucfirst($slot->status ?? 'Available') }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right space-x-2">
                                    <!-- Edit Button -->
                                    @if(!$slot->is_booked)
                                    <button type="button" 
                                            onclick="openEditModal('{{ $slot->id }}', '{{ \Carbon\Carbon::parse($slot->start_time)->format('Y-m-d\TH:i') }}', '{{ \Carbon\Carbon::parse($slot->end_time)->format('Y-m-d\TH:i') }}')" 
                                            class="inline-flex items-center gap-1 px-3 py-1.5 border border-blue-300 text-xs font-bold rounded-lg text-blue-700 bg-blue-50 hover:bg-blue-600 hover:text-white transition-all cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        Edit
                                    </button>
                                    @endif

                                    <!-- Delete Button -->
                                    <form action="{{ route('slots.destroy', $slot->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this time slot?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 border border-red-300 text-xs font-bold rounded-lg text-red-700 bg-red-50 hover:bg-red-600 hover:text-white transition-all cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-slate-500">
                                    <svg class="w-12 h-12 mx-auto text-slate-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <p class="font-bold text-slate-700">No available time slots created yet.</p>
                                    <p class="text-xs text-slate-500 mt-1">Click the green "+ Create Slot" button above to add a schedule slot.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Create Slot Modal -->
            <div id="slotModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-slate-200">
                    <div class="p-5 px-6 text-white flex items-center justify-between border-b border-slate-800" style="background-color: #0f172a;">
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5" style="color: #34d399;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                            <h3 class="font-black text-lg text-white">Create Available Slot</h3>
                        </div>
                        <button onclick="toggleSlotModal()" type="button" class="text-slate-400 hover:text-white text-2xl font-bold leading-none cursor-pointer">&times;</button>
                    </div>

                    <form action="{{ route('slots.store') }}" method="POST" class="p-6 space-y-5">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Department</label>
                            <div class="relative">
                                <input type="text" value="{{ auth()->user()->department ?? 'General Practice' }}" readonly class="w-full px-4 py-3 bg-gray-100 text-gray-800 font-semibold rounded-lg border border-gray-300 focus:outline-none cursor-not-allowed pr-10">
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-gray-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                </div>
                            </div>
                            <input type="hidden" name="department" value="{{ auth()->user()->department ?? 'General Practice' }}">
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-2">Shift Start Time</label>
                            <input type="datetime-local" name="start_time" required class="w-full rounded-xl border-2 border-slate-300 bg-slate-50 text-slate-900 text-sm font-semibold py-2.5 px-3">
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-2">Shift End Time</label>
                            <input type="datetime-local" name="end_time" required class="w-full rounded-xl border-2 border-slate-300 bg-slate-50 text-slate-900 text-sm font-semibold py-2.5 px-3">
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-2">Consultation Duration per Patient</label>
                            <select name="duration" required class="w-full rounded-xl border-2 border-slate-300 bg-slate-50 text-slate-900 text-sm font-semibold py-2.5 px-3">
                                <option value="15" selected>15 Minutes per Slot</option>
                                <option value="20">20 Minutes per Slot</option>
                                <option value="30">30 Minutes per Slot</option>
                                <option value="45">45 Minutes per Slot</option>
                                <option value="60">60 Minutes per Slot</option>
                            </select>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200">
                            <button type="button" onclick="toggleSlotModal()" class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-xl transition-all cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" class="py-2.5 px-5 bg-blue-600 hover:bg-blue-700 text-white font-black text-xs rounded-xl shadow-md transition-all cursor-pointer">
                                Create Slot
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit Slot Modal -->
            <div id="editSlotModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-slate-200">
                    <div class="p-5 px-6 text-white flex items-center justify-between border-b border-slate-800" style="background-color: #0f172a;">
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <h3 class="font-black text-lg text-white">Modify Available Slot</h3>
                        </div>
                        <button onclick="toggleEditModal()" type="button" class="text-slate-400 hover:text-white text-2xl font-bold leading-none cursor-pointer">&times;</button>
                    </div>

                    <form id="editSlotForm" action="" method="POST" class="p-6 space-y-5">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-2">Slot Start Time</label>
                            <input type="datetime-local" id="edit_start_time" name="start_time" required class="w-full rounded-xl border-2 border-slate-300 bg-slate-50 text-slate-900 text-sm font-semibold py-2.5 px-3">
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-2">Slot End Time</label>
                            <input type="datetime-local" id="edit_end_time" name="end_time" required class="w-full rounded-xl border-2 border-slate-300 bg-slate-50 text-slate-900 text-sm font-semibold py-2.5 px-3">
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200">
                            <button type="button" onclick="toggleEditModal()" class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-xl transition-all cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" class="py-2.5 px-5 bg-blue-600 hover:bg-blue-700 text-white font-black text-xs rounded-xl shadow-md transition-all cursor-pointer">
                                Update Slot
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <!-- Scripts to toggle modal visibility and load slot edit data -->
    <script>
        function toggleSlotModal() {
            const modal = document.getElementById('slotModal');
            if (modal) {
                modal.classList.toggle('hidden');
            }
        }

        function openEditModal(id, startTime, endTime) {
            const form = document.getElementById('editSlotForm');
            form.action = `/slots/${id}`;
            
            document.getElementById('edit_start_time').value = startTime;
            document.getElementById('edit_end_time').value = endTime;
            
            toggleEditModal();
        }

        function toggleEditModal() {
            const modal = document.getElementById('editSlotModal');
            if (modal) {
                modal.classList.toggle('hidden');
            }
        }
    </script>
</x-app-layout>