<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold text-slate-900">Add Daily Wellness Log</h2></x-slot>
    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6 rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm text-teal-900">
                This page is for personal wellness tracking only. It does not provide a diagnosis or replace professional care.
            </div>
            <form method="POST" action="{{ route('patient.wellness.store') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                @csrf
                @include('patient.wellness._form')
            </form>
        </div>
    </div>
</x-app-layout>
