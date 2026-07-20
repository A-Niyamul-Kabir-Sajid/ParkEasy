@extends('layouts.guest')

@section('content')
    <div class="flex flex-col gap-6 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-rose-500/10 ring-1 ring-rose-500/30">
            <i class="fa-solid fa-right-from-bracket text-2xl text-rose-400"></i>
        </div>

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">
                Confirm log out
            </h1>
            <p class="mt-2 text-sm text-[#9ca3af]">
                You are signed in as
                <span class="font-semibold text-white">{{ Auth::user()->name }}</span>.
                Logging out will end your current session on this device.
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-md border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('logout') }}" class="flex flex-col gap-3">
            @csrf

            <button
                type="submit"
                class="btn-primary-custom flex w-full items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold"
            >
                <i class="fa-solid fa-right-from-bracket"></i>
                Yes, log me out
            </button>

            <a
                href="{{ url()->previous() ?: route('dashboard') }}"
                class="rounded-md border border-white/10 px-4 py-2.5 text-sm font-semibold text-[#9ca3af] transition hover:bg-white/5 hover:text-white"
            >
                Cancel and stay signed in
            </a>
        </form>

        <p class="text-xs text-[#9ca3af]/70">
            For your security, pressing the browser back button after logging out
            will not bring back your session.
        </p>
    </div>
@endsection
