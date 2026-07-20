<x-guest-layout>
    <div class="flex flex-col gap-6 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full border border-rose-500/30 bg-rose-500/10 text-rose-400">
            <i class="fa-solid fa-arrow-right-from-bracket text-2xl"></i>
        </div>

        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-white">Confirm log out</h1>
            <p class="mt-2 text-sm text-[#9ca3af]">
                You are signed in as
                <span class="font-semibold text-white">{{ Auth::user()->name }}</span>.
                Logging out will end your current session on this device.
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-[#10b981]/30 bg-[#10b981]/10 p-3 text-sm font-semibold text-[#10b981]">
                <i class="fa-solid fa-circle-check mr-1"></i>{{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('logout') }}" class="flex flex-col gap-3">
            @csrf
            <button type="submit" class="btn-primary-custom w-full justify-center bg-rose-500 hover:bg-rose-600">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                Yes, log me out
            </button>
            <a href="{{ url()->previous() ?: route('dashboard') }}" class="btn-secondary-custom w-full justify-center">
                Cancel and stay signed in
            </a>
        </form>

        <p class="text-xs text-[#9ca3af]">
            <i class="fa-solid fa-shield-halved mr-1 text-[#6366f1]"></i>
            We require explicit confirmation so the browser back button can&rsquo;t silently destroy your session.
        </p>
    </div>
</x-guest-layout>
