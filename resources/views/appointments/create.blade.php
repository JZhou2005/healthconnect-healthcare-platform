<x-app-layout>
    <div class="py-8 bg-slate-50 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Title Header -->
            <div class="flex items-center justify-between">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-slate-900">
                    Book a Doctor Appointment
                </h1>
            </div>

            <!-- Flash Success Notification -->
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

            <!-- Flash Error Notification -->
            @if(session('error'))
            <div class="flex items-center gap-3 p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 shadow-sm">
                <div class="flex-shrink-0 p-1.5 bg-rose-500 text-white rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div class="text-sm font-medium">
                    {{ session('error') }}
                </div>
            </div>
            @endif

            <!-- Filter Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6">
                <form action="{{ route('appointments.create') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    
                    <!-- Filter by Department (Clears doctor_id before auto-submitting) -->
                    <div class="md:col-span-4">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Filter by Department</label>
                        <select name="department" onchange="this.form.doctor_id.value=''; this.form.submit();" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-800 text-sm focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 py-2.5 px-3">
                            <option value="">All Departments</option>
                            @foreach($departments ?? [] as $dept)
                                <option value="{{ $dept }}" {{ request('department') == $dept ? 'selected' : '' }}>
                                    {{ $dept }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filter by Doctor -->
                    <div class="md:col-span-4">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Filter by Doctor</label>
                        <select name="doctor_id" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-800 text-sm focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 py-2.5 px-3">
                            <option value="">All Doctors</option>
                            @foreach($doctors ?? [] as $doctor)
                                <option value="{{ $doctor->id }}" {{ ($selectedDoctorId ?? '') == $doctor->id ? 'selected' : '' }}>
                                    {{ $doctor->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div class="md:col-span-4 flex items-center gap-2">
                        <button type="submit" class="w-full py-2.5 px-6 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm rounded-xl shadow-md transition-all cursor-pointer">
                            Search Slots
                        </button>
                        <a href="{{ route('appointments.create') }}" class="py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm rounded-xl transition-all text-center">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Available Slots Table Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                <div class="p-4 px-6 bg-blue-600 text-white font-bold text-base">
                    Available Real-Time Slots
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-600 uppercase">
                                <th class="py-3.5 px-6">Doctor</th>
                                <th class="py-3.5 px-6">Department</th>
                                <th class="py-3.5 px-6">Date & Start Time</th>
                                <th class="py-3.5 px-6">End Time</th>
                                <th class="py-3.5 px-6">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                            @forelse($slots ?? [] as $slot)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-4 px-6 font-bold text-slate-900">
                                    {{ $slot->doctor->name ?? 'Unassigned' }}
                                </td>
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-cyan-100 text-cyan-800">
                                        {{ $slot->department }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 font-medium text-slate-800">
                                    {{ \Carbon\Carbon::parse($slot->start_time)->format('M d, Y - h:i A') }}
                                </td>
                                <td class="py-4 px-6 text-slate-600">
                                    {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}
                                </td>
                                <td class="py-4 px-6">
                                    <form action="{{ route('appointments.store') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="slot_id" value="{{ $slot->id }}">
                                        <button type="submit" class="py-2 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-lg transition-all cursor-pointer">
                                            Book Appointment
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400 font-medium">
                                    No time slots are currently available matching your criteria.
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