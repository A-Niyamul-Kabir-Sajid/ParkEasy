<x-layout title="Sign up">
    <div class="mx-auto max-w-md animate-rise">
        <div class="card">
            <h1 class="section-title mb-1">Create your account</h1>
            <p class="muted mb-6 text-sm">Choose how you want to use ParkEasy.</p>

            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="label">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                        class="input" />
                </div>

                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                        class="input" />
                </div>

                <div>
                    <label for="phone" class="label">Phone <span class="text-slate-400">(optional)</span></label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" class="input" />
                </div>

                <div>
                    <label class="label">I want to</label>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($roles as $roleValue)
                            <label class="flex cursor-pointer flex-col gap-0.5 rounded-xl border border-slate-300 px-3.5 py-3 text-sm transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:checked]:shadow-sm dark:border-slate-700 dark:has-[:checked]:border-brand-400 dark:has-[:checked]:bg-brand-950/40">
                                <span class="flex items-center gap-2">
                                    <input type="radio" name="role" value="{{ $roleValue }}" {{ old('role', 'driver') === $roleValue ? 'checked' : '' }} required
                                        class="border-slate-300 text-brand-600 focus:ring-brand-500">
                                    <span class="font-semibold capitalize">{{ $roleValue }}</span>
                                </span>
                                <span class="text-xs muted">
                                    {{ $roleValue === 'owner' ? 'List my parking lot' : 'Find parking' }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" name="password" type="password" required class="input" />
                </div>

                <div>
                    <label for="password_confirmation" class="label">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="input" />
                </div>

                <button type="submit" class="btn btn-primary w-full">
                    Create account
                </button>
            </form>

            <p class="muted mt-6 text-center text-sm">
                Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">Log in</a>
            </p>
        </div>
    </div>
</x-layout>