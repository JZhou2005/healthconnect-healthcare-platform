<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your account's profile information and details.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <!-- Common: Name -->
        <div>
            <x-input-label for="name" :value="__('Full Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <!-- Common: Email -->
        <div>
            <x-input-label for="email" :value="__('Email Address')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <!-- DOCTOR-SPECIFIC PROFILE FIELDS -->
        @if($user->role === 'doctor')
            <div class="border-t border-gray-200 pt-4 mt-4 space-y-4">
                <h3 class="text-md font-semibold text-indigo-700">Doctor Console Information</h3>
                
                <div>
                    <x-input-label for="room_number" :value="__('Consultation Room Number')" />
                    <x-text-input id="room_number" name="room_number" type="text" class="mt-1 block w-full" :value="old('room_number', $user->room_number)" placeholder="e.g. Room 102" />
                    <x-input-error class="mt-2" :messages="$errors->get('room_number')" />
                </div>

                <div>
                    <x-input-label for="specialization" :value="__('Medical Specialization')" />
                    <x-text-input id="specialization" name="specialization" type="text" class="mt-1 block w-full" :value="old('specialization', $user->specialization)" placeholder="e.g. General Practitioner, Cardiology" />
                    <x-input-error class="mt-2" :messages="$errors->get('specialization')" />
                </div>

                <div>
                    <x-input-label for="max_daily_patients" :value="__('Maximum Daily Patient Limit')" />
                    <x-text-input id="max_daily_patients" name="max_daily_patients" type="number" class="mt-1 block w-full" :value="old('max_daily_patients', $user->max_daily_patients ?? 30)" />
                    <x-input-error class="mt-2" :messages="$errors->get('max_daily_patients')" />
                </div>
            </div>
        @endif

        <!-- PATIENT-SPECIFIC PROFILE FIELDS -->
        @if($user->role === 'patient')
            <div class="border-t border-gray-200 pt-4 mt-4 space-y-4">
                <h3 class="text-md font-semibold text-indigo-700">Patient Personal Record</h3>

                <div>
                    <x-input-label for="ic_number" :value="__('IC / Passport Number')" />
                    <x-text-input id="ic_number" name="ic_number" type="text" class="mt-1 block w-full" :value="old('ic_number', $user->ic_number)" placeholder="e.g. 950101-14-1234" />
                    <x-input-error class="mt-2" :messages="$errors->get('ic_number')" />
                </div>

                <div>
                    <x-input-label for="phone_number" :value="__('Phone Number')" />
                    <x-text-input id="phone_number" name="phone_number" type="text" class="mt-1 block w-full" :value="old('phone_number', $user->phone_number)" placeholder="e.g. +60123456789" />
                    <x-input-error class="mt-2" :messages="$errors->get('phone_number')" />
                </div>

                <div>
                    <x-input-label for="emergency_contact" :value="__('Emergency Contact Number')" />
                    <x-text-input id="emergency_contact" name="emergency_contact" type="text" class="mt-1 block w-full" :value="old('emergency_contact', $user->emergency_contact)" placeholder="e.g. +60198765432" />
                    <x-input-error class="mt-2" :messages="$errors->get('emergency_contact')" />
                </div>
            </div>
        @endif

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save Changes') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>