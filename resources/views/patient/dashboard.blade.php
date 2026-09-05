<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Patient Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Flash Session Alerts -->
            @if (session('success'))
                <div class="p-4 bg-green-100 border-l-4 border-green-500 text-green-700 rounded-lg shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 bg-red-100 border-l-4 border-red-500 text-red-700 rounded-lg shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Active Ticket Display OR Booking Console -->
            @if(isset($activeTicket) && $activeTicket)
                <!-- Active Queue Ticket Card -->
                <div class="bg-white p-8 rounded-2xl border-2 border-blue-500 shadow-lg text-center max-w-2xl mx-auto">
                    @php
                        $statusColors = [
                            'arrived' => 'bg-emerald-100 text-emerald-800',
                            'called' => 'bg-amber-100 text-amber-800',
                            'in_consultation' => 'bg-blue-100 text-blue-800',
                            'waiting' => 'bg-slate-100 text-slate-800',
                        ];
                        $badgeClass = $statusColors[strtolower($activeTicket->status)] ?? 'bg-blue-100 text-blue-800';
                    @endphp

                    <span class="inline-block px-4 py-1 text-xs font-bold rounded-full {{ $badgeClass }} uppercase tracking-wide">
                        Status: {{ str_replace('_', ' ', strtoupper($activeTicket->status)) }}
                    </span>

                    <h3 class="text-gray-500 text-sm font-bold uppercase tracking-wider mt-4">Your Active Queue Ticket</h3>
                    <h2 class="text-6xl font-extrabold text-blue-600 my-2">#{{ $activeTicket->ticket_number }}</h2>

                    <p class="text-gray-700 font-semibold text-lg">
                        Doctor: {{ \Illuminate\Support\Str::startsWith($activeTicket->doctor->name ?? '', 'Dr.') ? $activeTicket->doctor->name : 'Dr. ' . ($activeTicket->doctor->name ?? 'Assigned Medical Specialist') }}
                    </p>

                    <div class="mt-6 p-4 bg-blue-50 rounded-xl border border-blue-100 text-sm text-blue-900">
                        📌 You currently have an active ticket in line. You cannot book a new ticket until your current consultation is completed.
                    </div>
                </div>
            @else
                <!-- Book Consultation Ticket Console -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 max-w-2xl mx-auto">
                    <div class="mb-6">
                        <h3 class="text-xl font-bold text-gray-900">Welcome back, {{ Auth::user()->name }}!</h3>
                        <p class="text-sm text-gray-500">Here is your live active queue ticket and booking console.</p>
                        
                        @if(!empty($nextPublicHoliday))
                            <div class="mt-4 p-4 rounded-lg border" style="background-color: #eff6ff !important; border-color: #bfdbfe !important;">
                                <p class="text-sm font-semibold" style="color: #1e40af !important;">
                                    📅 Next Public Holiday: {{ \Carbon\Carbon::parse($nextPublicHoliday['date'])->format('d M Y') }} – {{ $nextPublicHoliday['name'] }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <form action="{{ route('patient.queue.store') }}" method="POST">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Book Consultation Ticket</label>
                            <label class="block text-xs text-gray-500 mb-1">Select Doctor</label>
                            <select name="doctor_id" id="doctor_select" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500" required>
                                <option value="">-- Select an Available Doctor --</option>
                                @if(isset($availableDoctors) && count($availableDoctors) > 0)
                                    @php
                                        $uniqueDoctors = collect($availableDoctors)->map(function ($doc) {
                                            $isObj = is_object($doc);
                                            $id = $isObj ? ($doc->id ?? null) : ($doc['id'] ?? null);
                                            $name = $isObj ? ($doc->name ?? '') : ($doc['name'] ?? '');
                                            
                                            $spec = $isObj 
                                                ? ($doc->specialization ?? $doc->doctorProfile?->specialization ?? $doc->profile?->specialization ?? null)
                                                : ($doc['specialization'] ?? $doc['doctor_profile']['specialization'] ?? $doc['profile']['specialization'] ?? null);

                                            $cleanName = strtolower(trim(preg_replace('/^Dr\.\s*/i', '', $name)));

                                            return [
                                                'id' => $id,
                                                'name' => $name,
                                                'clean_name' => $cleanName,
                                                'specialization' => $spec,
                                                'has_spec' => !empty($spec),
                                            ];
                                        })
                                        ->sortByDesc('has_spec')
                                        ->unique('clean_name');
                                    @endphp

                                    @foreach($uniqueDoctors as $doc)
                                        @php
                                            $docName = \Illuminate\Support\Str::startsWith($doc['name'] ?? '', 'Dr.') ? $doc['name'] : 'Dr. ' . ($doc['name'] ?? 'Medical Specialist');
                                        @endphp
                                        <option value="{{ $doc['id'] }}">
                                            {{ $docName }}{{ $doc['specialization'] ? ' — ' . $doc['specialization'] : '' }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="mb-6">
                            <label class="block text-xs text-gray-500 mb-1">Reason for Visit (Optional)</label>
                            <input type="text" name="reason" placeholder="e.g. Regular Checkup, Fever, Cough" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <button type="submit" id="submit_queue_btn" disabled class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition duration-200 shadow-md opacity-50 cursor-not-allowed">
                            🎫 GET QUEUE TICKET NOW
                        </button>
                    </form>
                </div>
            @endif

            <!-- Check-In Action Card -->
            <div style="background-color: #ffffff; padding: 24px; border-radius: 12px; border: 2px solid #3b82f6; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div>
                    <h3 style="font-size: 20px; font-weight: 800; color: #1e3a8a; margin: 0;">
                        🏥 Arrived at the Clinic?
                    </h3>
                    <p style="font-size: 14px; font-weight: 600; color: #475569; margin-top: 4px;">
                        Virtually check in to today's appointment to receive your queue ticket number immediately.
                    </p>
                </div>
                <div>
                    <a href="{{ route('patient.checkin.index') }}" 
                       style="display: inline-block; background-color: #2563eb; color: #ffffff !important; font-weight: 800; font-size: 15px; padding: 12px 24px; border-radius: 8px; text-decoration: none; box-shadow: 0 4px 6px rgba(37, 99, 235, 0.3);">
                        📲 Go to Check-In Page &rarr;
                    </a>
                </div>
            </div>

            <!-- Existing Dashboard Content -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    {{ __("You're logged in!") }}
                </div>
            </div>

        </div>
    </div>

    <!-- Client-side Validation Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const doctorSelect = document.getElementById('doctor_select');
            const submitBtn = document.getElementById('submit_queue_btn');

            if (doctorSelect && submitBtn) {
                function toggleButtonState() {
                    if (doctorSelect.value === '') {
                        submitBtn.disabled = true;
                        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
                    } else {
                        submitBtn.disabled = false;
                        submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                    }
                }

                toggleButtonState();
                doctorSelect.addEventListener('change', toggleButtonState);
            }
        });
    </script>
    
    <!-- Real-Time Auto-Refresh Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            setInterval(function () {
                const activeElement = document.activeElement;
                const isInteracting = activeElement && ['INPUT', 'SELECT', 'TEXTAREA'].includes(activeElement.tagName);
                
                if (!isInteracting) {
                    window.location.reload();
                }
            }, 5000);
        });
    </script>
</x-app-layout>