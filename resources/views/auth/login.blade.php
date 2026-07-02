<x-layout title="Log in">
    <div class="mx-auto max-w-md animate-rise">
        <div class="card">
            <h1 class="section-title mb-1">Welcome back</h1>
            <p class="muted mb-6 text-sm">Log in to manage your bookings or parking lots.</p>

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                        class="input" />
                </div>

                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" name="password" type="password" required
                        class="input" />
                </div>

                <label class="flex items-center gap-2 text-sm muted">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    Remember me
                </label>

                <button type="submit" class="btn btn-primary w-full">
                    Log in
                </button>
            </form>

            <p class="muted mt-6 text-center text-sm">
                Don't have an account?
                <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">Sign up</a>
            </p>
        </div>
    </div>
</x-layout>