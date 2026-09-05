<x-app-layout>
    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-lg shadow-md border border-gray-200 overflow-hidden">
            
            <!-- Table Header Bar -->
            <div class="bg-gray-800 text-white px-6 py-4 flex justify-between items-center">
                <h2 class="text-lg font-bold flex items-center gap-2">
                    📋 All Clinical Consultation Records
                </h2>
                <a href="{{ route('encounters.create') }}" class="bg-white text-gray-900 hover:bg-gray-100 text-xs font-semibold px-3 py-2 rounded shadow-sm transition">
                    + New Consultation Log
                </a>
            </div>

            <!-- Consultation Records Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-gray-700 text-sm uppercase tracking-wider">
                            <th class="py-3 px-6 font-bold">Record #</th>
                            <th class="py-3 px-6 font-bold">Date</th>
                            <th class="py-3 px-6 font-bold">Patient</th>
                            <th class="py-3 px-6 font-bold">Doctor</th>
                            <th class="py-3 px-6 font-bold">Diagnosis</th>
                            <th class="py-3 px-6 font-bold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm text-gray-800">
                        @forelse($encounters as $encounter)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="py-4 px-6 font-medium">#{{ $encounter->id }}</td>
                                <td class="py-4 px-6">{{ $encounter->encounter_date }}</td>
                                <td class="py-4 px-6">{{ $encounter->patient->name ?? 'N/A' }}</td>
                                <td class="py-4 px-6">{{ $encounter->doctor->name ?? 'N/A' }}</td>
                                <td class="py-4 px-6">{{ $encounter->diagnosis }}</td>
                                <td class="py-4 px-6">
                                    <a href="{{ route('encounters.show', $encounter->id) }}" class="inline-block border border-blue-500 text-blue-600 hover:bg-blue-50 font-medium px-3 py-1 rounded text-xs transition">
                                        View / Prescribe
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-gray-500">
                                    No consultation records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Links -->
            @if($encounters->hasPages())
                <div class="p-4 border-t border-gray-200">
                    {{ $encounters->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>