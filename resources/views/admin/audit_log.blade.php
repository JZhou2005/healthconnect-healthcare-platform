<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold">Clinical Compliance Audit</h2></x-slot>
    <div class="mx-auto max-w-7xl p-4 sm:p-8">
        @include('encounters.feedback')
        <a href="{{ route('admin.dashboard') }}" class="mb-4 inline-block text-teal-700">Back to dashboard</a>
        <p class="mb-4 font-semibold text-teal-800">Record Masking Enabled</p>
        @include('encounters.filters')
        <div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50"><tr>@foreach(['Masked record', 'Date', 'Masked patient', 'Doctor', 'Diagnosis summary', 'Private notes', 'Prescriptions', 'Privacy controls'] as $heading)<th class="p-4">{{ $heading }}</th>@endforeach</tr></thead>
            <tbody>@forelse($encounters as $encounter)<tr class="border-t">
                <td class="p-4">{{ $encounter->record_id }}</td><td class="p-4">{{ $encounter->encounter_date?->format('d M Y, H:i') }}</td>
                <td class="p-4">{{ $encounter->patient_name }}</td><td class="p-4">{{ $encounter->doctor_name ?? 'N/A' }}</td>
                <td class="p-4">{{ Str::limit($encounter->diagnosis, 80) }}</td><td class="p-4">{{ $encounter->private_note_status }} {{ $encounter->private_notes }}</td>
                <td class="p-4">{{ $encounter->prescriptions_count }}</td><td class="p-4"><span class="rounded bg-teal-50 px-2 py-1 text-teal-800">Record Masking Enabled</span></td>
            </tr>@empty<tr><td colspan="8" class="p-6">No records match your filters.</td></tr>@endforelse</tbody>
        </table></div>
        <div class="mt-4">{{ $encounters->links() }}</div>
    </div>
</x-app-layout>
