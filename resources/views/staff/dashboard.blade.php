<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Front Desk — Arrival Management') }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="{}" x-init="
    setInterval(() => {
        window.location.reload();
    }, 5000);
    ">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 mb-4 text-sm rounded-lg border" style="background-color: #f0fdf4 !important; border-color: #bbf7d0 !important; color: #166534 !important;">
                    <span class="font-medium">Success!</span> {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 mb-4 text-sm rounded-lg border" style="background-color: #fef2f2 !important; border-color: #fecaca !important; color: #991b1b !important;">
                    <span class="font-medium">Error!</span> {{ session('error') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-1">Today's Waiting Patients</h3>
                <p class="text-sm text-gray-500 mb-6">Mark a patient as arrived once they physically check in at the front desk.</p>

                @if($waitingTickets->isEmpty())
                    <p class="text-gray-500 text-sm italic">No patients currently waiting for any doctor.</p>
                @else
                    @foreach($waitingTickets as $doctorId => $tickets)
                        <div class="mb-8">
                            <h4 class="text-md font-semibold text-gray-800 mb-3 border-b pb-2">
                                {{ \Illuminate\Support\Str::startsWith($tickets->first()->doctor->name ?? '', 'Dr.') ? $tickets->first()->doctor->name : 'Dr. ' . ($tickets->first()->doctor->name ?? 'Unknown') }}
                            </h4>

                            <div class="space-y-3">
                                @foreach($tickets as $ticket)
                                    <div class="flex items-center justify-between border rounded-lg p-4">
                                        <div>
                                            <span class="font-bold text-gray-900">#{{ $ticket->ticket_number }}</span>
                                            <span class="text-gray-600 ml-2">{{ $ticket->patient->name ?? 'Unknown Patient' }}</span>
                                            <span class="ml-3 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                                style="background-color: #fef9c3 !important; color: #854d0e !important;">
                                                Waiting
                                            </span>
                                        </div>

                                        <form action="{{ route('staff.queue.markArrived', $ticket->id) }}" method="POST">
                                            @csrf
                                            <button type="submit"
                                                style="background-color: #4f46e5 !important; color: #ffffff !important;"
                                                class="font-black text-sm px-6 py-3 rounded-lg border-none cursor-pointer shadow-md hover:shadow-lg transition-all uppercase flex items-center justify-center gap-1.5">
                                                ✅ Mark Arrived
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

        </div>
    </div>
</x-app-layout>