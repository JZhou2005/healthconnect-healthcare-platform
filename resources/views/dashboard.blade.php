<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Patient Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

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
</x-app-layout>