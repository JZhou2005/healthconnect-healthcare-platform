<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold text-slate-900">Edit Healthcare Package</h2></x-slot>
    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <form action="{{ route('admin.packages.update', $healthcarePackage) }}" method="POST" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                @csrf
                @method('PUT')
                @include('admin.packages._form', ['submitLabel' => 'Save changes'])
            </form>
        </div>
    </div>
</x-app-layout>
