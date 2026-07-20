<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Phone -->
        <div class="mt-4">
            <x-input-label for="phone" :value="__('Phone Number')" />
            <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" :value="old('phone')" required placeholder="e.g. +8801700000000" autocomplete="tel" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <!-- Role -->
        <div class="mt-4">
            <x-input-label :value="__('I want to')" />
            <div class="mt-2 grid grid-cols-2 gap-3">
                @php
                    $roleOptions = [
                        ['value' => '20', 'name' => 'owner', 'label' => 'Owner', 'hint' => 'List my parking lot', 'icon' => 'fa-building-user'],
                        ['value' => '30', 'name' => 'driver', 'label' => 'Driver', 'hint' => 'Find parking', 'icon' => 'fa-car-side'],
                    ];
                @endphp
                @foreach ($roleOptions as $option)
                    <label class="flex cursor-pointer flex-col gap-1 rounded-md border border-white/10 bg-white/5 px-3.5 py-3 text-sm transition-all duration-300 hover:border-white/20 has-[:checked]:border-[#6366f1] has-[:checked]:bg-[#6366f1]/15">
                        <span class="flex items-center gap-2">
                            <input type="radio" name="role" value="{{ $option['value'] }}" {{ (string) old('role', '30') === $option['value'] ? 'checked' : '' }} required
                                class="border-white/10 bg-white/5 text-[#6366f1] focus:ring-[#6366f1] focus:ring-offset-0">
                            <span class="font-bold text-white flex items-center gap-1.5">
                                <i class="fa-solid {{ $option['icon'] }} text-xs text-[#6366f1]"></i>
                                {{ $option['label'] }}
                            </span>
                        </span>
                        <span class="text-[11px] text-[#9ca3af] ml-5">{{ $option['hint'] }}</span>
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-6">
            <a class="underline text-sm text-[#9ca3af] hover:text-white rounded-md focus:outline-none" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button>
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
