<x-layout title="Browse parking lots">
    <div class="mx-auto max-w-7xl">
        <div class="mb-10 text-center">
            <h1 class="text-3xl font-black text-white leading-tight">Browse Parking Lots</h1>
            <p class="mt-2 text-sm text-[#9ca3af]">
                Find verified, secure parking spaces near you with live availability.
            </p>
        </div>

        <form method="GET" action="{{ route('parking-lots.browse') }}" class="mx-auto mb-10 flex w-full max-w-md gap-2">
            <div class="relative w-full">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-500"></i>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Search parking lots by name or address..."
                    class="w-full rounded bg-white/5 border border-white/10 pl-10 pr-4 py-2.5 text-sm text-white placeholder:text-gray-500 focus:border-[#6366f1] focus:ring-0 focus:outline-none"
                >
            </div>
            <button type="submit" class="btn-primary-custom px-5 py-2.5 text-sm font-bold shrink-0">
                Search
            </button>
        </form>

        @if ($lots->isEmpty())
            <div class="mx-auto max-w-md rounded-xl border border-dashed border-white/20 bg-white/5 px-6 py-12 text-center text-sm text-[#9ca3af]">
                <i class="fa-solid fa-circle-info text-2xl text-[#06b6d4] mb-2 block"></i>
                @if ($search !== '')
                    No verified parking lots match &ldquo;{{ $search }}&rdquo;.
                @else
                    No verified parking lots yet. Check back soon.
                @endif
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($lots as $lot)
                    <a href="{{ route('parking-lots.show', $lot) }}" class="block h-full group">
                        <x-parking-lot-summary :lot="$lot">
                            <x-slot name="actions">
                                <span class="btn-primary-custom px-3 py-1.5 text-xs opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                    View Slots <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                </span>
                            </x-slot>
                        </x-parking-lot-summary>
                    </a>
                @endforeach
            </div>

            <div class="mt-8 bg-transparent text-[#9ca3af] pagination-container">
                {{ $lots->links() }}
            </div>
        @endif

        <section class="mt-16 border-t border-white/5 pt-10">
            <h2 class="text-center text-xl font-extrabold text-white flex items-center justify-center gap-2">
                <i class="fa-solid fa-map-location-dot text-[#6366f1]"></i> Interactive Map View
            </h2>
            <p class="mx-auto mt-2 max-w-md text-center text-sm text-[#9ca3af]">
                Explore verified lots and spaces on the map with real-time status details.
            </p>
            <div class="mx-auto mt-6 max-w-4xl">
                <x-parking-map-toggle />
            </div>
        </section>
    </div>
</x-layout>