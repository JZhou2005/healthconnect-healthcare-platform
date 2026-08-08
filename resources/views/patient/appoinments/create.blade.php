<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Book an Appointment') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                
                <form action="{{ route('patient.appointments.store') }}" method="POST">
                    @csrf

                    <!-- Select Doctor -->
                    <div class="mb-4">
                        <label for="doctor_id" class="block font-medium text-sm text-gray-700">Select Doctor</label>
                        <select name="doctor_id" id="doctor_id" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full mt-1" required>
                            <option value="">-- Choose a Doctor --</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}">{{ $doctor->name }}</option>
                            @endforeach
                        </select>
                        @error('doctor_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <!-- Date & Time Row -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="appointment_date" class="block font-medium text-sm text-gray-700">Appointment Date</label>
                            <input type="date" name="appointment_date" id="appointment_date" min="{{ date('Y-m-d') }}" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full mt-1" required>
                            @error('appointment_date') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="appointment_time" class="block font-medium text-sm text-gray-700">Time Slot</label>
                            <input type="time" name="appointment_time" id="appointment_time" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full mt-1" required>
                            @error('appointment_time') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Reason -->
                    <div class="mb-6">
                        <label for="reason" class="block font-medium text-sm text-gray-700">Reason for Visit (Optional)</label>
                        <textarea name="reason" id="reason" rows="3" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full mt-1" placeholder="Describe symptoms or purpose..."></textarea>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex items-center justify-end gap-4">
                        <a href="{{ route('patient.dashboard') }}" class="text-gray-600 hover:underline text-sm">Cancel</a>
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700">
                            Confirm Booking
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>