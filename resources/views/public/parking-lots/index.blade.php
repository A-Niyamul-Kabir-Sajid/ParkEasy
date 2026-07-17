<x-layout title="Browse parking lots">
    <div class="mx-auto max-w-7xl bg-gray-100 px-4 py-6 text-slate-900 sm:px-6 lg:px-8">
        <div class="mb-8 text-center">
            <h1 class="text-2xl font-semibold text-slate-900 sm:text-3xl">Browse parking lots</h1>
            <p class="mt-1 text-sm text-slate-600">
                Find a verified spot near you.
            </p>
        </div>

        <form method="GET" action="{{ route('parking-lots.browse') }}" class="mx-auto mb-8 flex w-full max-w-md gap-2">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Search by name"
                class="w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-500 focus:outline-none"
            >
            <button type="submit" class="shrink-0 rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                Search
            </button>
        </form>

        @if ($lots->isEmpty())
            <div class="mx-auto max-w-md rounded border border-dashed border-slate-300 bg-white px-4 py-12 text-center text-sm text-slate-600">
                @if ($search !== '')
                    No verified parking lots match &ldquo;{{ $search }}&rdquo;.
                @else
                    No verified parking lots yet. Check back soon.
                @endif
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($lots as $lot)
                    <a
                        href="{{ route('parking-lots.show', $lot) }}"
                        class="block rounded border border-slate-200 bg-white p-4 text-slate-900 transition hover:border-slate-400 hover:shadow-sm"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="text-base font-semibold text-slate-900">{{ $lot->name }}</h2>
                            <span class="shrink-0 rounded bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">
                                Verified
                            </span>
                        </div>

                        @if ($lot->description)
                            <p class="mt-1 line-clamp-2 text-sm text-slate-600">
                                {{ $lot->description }}
                            </p>
                        @endif

                        <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                            <div>
                                <dt class="text-slate-500">Hourly rate</dt>
                                <dd class="font-medium text-slate-900">৳{{ number_format((float) $lot->hourly_rate, 2) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Capacity</dt>
                                <dd class="font-medium text-slate-900">{{ (int) $lot->available_spots }} / {{ (int) $lot->total_capacity }}</dd>
                            </div>
                        </dl>

                        @php
                            $avg = $lot->averageRating();
                            $count = $lot->reviewCount();
                        @endphp
                        @if ($avg !== null)
                            <p class="mt-2 flex items-center gap-1 text-xs text-slate-600">
                                <span class="text-amber-500">&#9733;</span>
                                <span class="font-medium text-slate-900">{{ number_format($avg, 1) }}</span>
                                <span>({{ $count }} {{ Str::plural('review', $count) }})</span>
                            </p>
                        @endif

                        @if ($lot->owner)
                            <p class="mt-3 text-xs text-slate-500">
                                Managed by {{ $lot->owner->name }}
                            </p>
                        @endif
                    </a>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $lots->links() }}
            </div>
        @endif

        <section class="mt-10">
            <h2 class="text-center text-lg font-semibold text-slate-900">Map view</h2>
            <p class="mx-auto mt-1 max-w-md text-center text-sm text-slate-600">
                See verified lots around you with live availability.
            </p>
            <div class="mx-auto mt-4 max-w-4xl">
                <x-parking-map-toggle />
            </div>
        </section>
    </div>
</x-layout>