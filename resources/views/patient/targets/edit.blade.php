<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold text-slate-900">Edit Daily Goal</h2></x-slot>
    <div class="bg-slate-50 py-10"><div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">@include('partials.flash-messages') @if($errors->any())<div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"><p class="font-bold">Please correct the highlighted goal information.</p></div>@endif<form method="POST" action="{{ route('patient.targets.update', $healthTarget) }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">@csrf @method('PUT') @include('patient.targets._form')</form></div></div>
</x-app-layout>
