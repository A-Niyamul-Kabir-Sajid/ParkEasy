<x-layout title="{{ $lot->name }}">
    <div class="mb-4">
        <a href="{{ route('parking-lots.browse') }}" class="text-sm text-slate-600 hover:underline dark:text-slate-400">
            &larr; Back to browse
        </a>
    </div>

    <article class="rounded border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">{{ $lot->name }}</h1>
                @if ($lot->owner)
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                        Managed by {{ $lot->owner->name }}
                    </p>
                @endif
            </div>
            <span class="rounded bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                Verified
            </span>
        </div>

        @php
            $avg = $lot->averageRating();
            $count = $lot->reviewCount();
        @endphp

        @if ($avg !== null)
            <div class="mt-3 flex items-center gap-2 text-sm">
                <span class="text-amber-500" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                <span class="font-medium">{{ number_format($avg, 1) }}</span>
                <span class="text-slate-600 dark:text-slate-400">
                    ({{ $count }} {{ \Illuminate\Support\Str::plural('review', $count) }})
                </span>
            </div>
        @endif

        @if ($lot->description)
            <p class="mt-4 text-sm leading-relaxed text-slate-700 dark:text-slate-300">
                {{ $lot->description }}
            </p>
        @endif

        <dl class="mt-6 grid gap-4 sm:grid-cols-2">
            <div class="rounded border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Hourly rate</dt>
                <dd class="mt-1 text-lg font-semibold">৳{{ number_format((float) $lot->hourly_rate, 2) }}</dd>
            </div>
            <div class="rounded border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Available spots</dt>
                <dd class="mt-1 text-lg font-semibold">
                    {{ (int) $lot->available_spots }} / {{ (int) $lot->total_capacity }}
                </dd>
            </div>
            <div class="rounded border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Latitude</dt>
                <dd class="mt-1 text-sm font-medium">{{ $lot->latitude }}</dd>
            </div>
            <div class="rounded border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Longitude</dt>
                <dd class="mt-1 text-sm font-medium">{{ $lot->longitude }}</dd>
            </div>
        </dl>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <x-parking-map-toggle />

            @auth
                @if (auth()->user()->isDriver())
                    @if ((int) $lot->available_spots > 0)
                        <a
                            href="{{ route('driver.bookings.create', $lot) }}"
                            class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-slate-300"
                        >
                            Book a slot
                        </a>
                    @else
                        <span class="rounded bg-slate-200 px-4 py-2 text-sm font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            No spots available
                        </span>
                    @endif
                    <a href="{{ route('driver.bookings.index') }}" class="text-sm underline">
                        My bookings
                    </a>
                @elseif (auth()->user()->isOwner())
                    <a href="{{ route('owner.parking-lots.bookings', $lot) }}" class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-slate-300">
                        View bookings
                    </a>
                @else
                    <span class="text-sm text-slate-500 dark:text-slate-400">Bookings are only available to drivers.</span>
                @endif
            @else
                <a
                    href="{{ route('login') }}"
                    class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-slate-300"
                >
                    Log in to book
                </a>
                <a
                    href="{{ route('register') }}"
                    class="rounded border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800"
                >
                    Sign up
                </a>
            @endauth
        </div>
    </article>

    <section class="mt-8 rounded border border-slate-800 bg-slate-950 p-4 text-slate-100">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold">Parking spaces</h2>
            <div class="flex flex-wrap items-center gap-3 text-xs">
                <span class="inline-flex items-center gap-1">
                    <span class="inline-block h-3 w-3 rounded-sm bg-emerald-500"></span> Free
                </span>
                <span class="inline-flex items-center gap-1">
                    <span class="inline-block h-3 w-3 rounded-sm bg-rose-700"></span> Booked
                </span>
                <span class="inline-flex items-center gap-1">
                    <span class="inline-block h-3 w-3 rounded-sm bg-slate-700"></span> Closed / Past
                </span>
            </div>
        </div>

        @if ($spaces->isEmpty())
            <p class="rounded bg-slate-900 px-3 py-6 text-center text-sm text-slate-400">
                No parking spaces have been configured for this lot yet.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-full border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr>
                            <th class="sticky left-0 z-10 w-32 border-b border-slate-800 bg-slate-900 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide">
                                Space
                            </th>
                            <th class="w-28 border-b border-slate-800 bg-slate-900 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide">
                                Type
                            </th>
                            <th class="border-b border-slate-800 bg-slate-900 px-3 py-2 text-center text-xs font-semibold uppercase tracking-wide">
                                Status
                            </th>
                            @if ($slotGrid !== null && ($slotGrid['spaces'][0]['slots'] ?? []) !== [])
                                @foreach ($slotGrid['spaces'][0]['slots'] as $slot)
                                    <th class="border-b border-slate-800 px-2 py-2 text-xs font-medium tabular-nums">
                                        {{ \Illuminate\Support\Str::substr($slot['start'], 11, 5) }}
                                    </th>
                                @endforeach
                            @else
                                <th class="border-b border-slate-800 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide">
                                    Time slots (15 min)
                                </th>
                            @endif
                            <th class="sticky right-0 z-10 w-28 border-b border-slate-800 bg-slate-900 px-2 py-2 text-xs font-semibold uppercase tracking-wide">
                                Action
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($spaces as $space)
                            @php
                                $isMaintenance = $space->status === \App\Enums\ParkingSpaceStatus::Maintenance;
                                $spaceSlots = collect($slotGrid['spaces'] ?? [])
                                    ->firstWhere('space_index', (int) $space->space_index)['slots'] ?? [];
                                $firstFree = null;
                                foreach ($spaceSlots as $slot) {
                                    if ($slot['status'] === 'free') {
                                        $firstFree = $slot;
                                        break;
                                    }
                                }
                            @endphp
                            <tr>
                                <td class="sticky left-0 z-10 border-b border-slate-800 bg-slate-900 px-3 py-2 text-xs font-semibold">
                                    Parking No {{ str_pad((string) $space->space_index, 2, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="border-b border-slate-800 bg-slate-900 px-3 py-2 text-xs">
                                    <span class="rounded bg-slate-800 px-2 py-0.5 text-[11px] font-medium uppercase tracking-wide text-slate-200">
                                        {{ \Illuminate\Support\Str::headline($space->size) }}
                                    </span>
                                </td>
                                <td class="border-b border-slate-800 bg-slate-900 px-3 py-2 text-center text-xs">
                                    <span @class([
                                        'rounded px-2 py-0.5 text-[11px] font-medium',
                                        'bg-emerald-900 text-emerald-200' => ! $isMaintenance,
                                        'bg-amber-900 text-amber-200' => $isMaintenance,
                                    ])>
                                        {{ $space->status->label() }}
                                    </span>
                                </td>
                                @forelse ($spaceSlots as $slot)
                                    <td @class([
                                        'border-b border-slate-800 px-2 py-2 text-center text-xs tabular-nums',
                                        'bg-emerald-500 text-emerald-950' => $slot['status'] === 'free',
                                        'bg-rose-700 text-rose-50' => $slot['status'] === 'booked',
                                        'bg-slate-700 text-slate-400' => in_array($slot['status'], ['closed', 'past'], true),
                                    ])>
                                        @if ($slot['status'] === 'booked')
                                            Booked
                                        @elseif ($slot['status'] === 'free')
                                            Free
                                        @endif
                                    </td>
                                @empty
                                    <td class="border-b border-slate-800 px-3 py-2 text-xs text-slate-400">
                                        @if (! ($slotGrid['is_open'] ?? false))
                                            Lot closed today.
                                        @else
                                            No slots today.
                                        @endif
                                    </td>
                                @endforelse
                                <td class="sticky right-0 z-10 border-b border-slate-800 bg-slate-900 px-2 py-2 text-center">
                                    @auth
                                        @if (auth()->user()->isDriver() && ! $isMaintenance && $firstFree !== null)
                                            <a
                                                href="{{ route('driver.bookings.create', ['parking_lot' => $lot, 'date' => $slotGridDate, 'space_index' => $space->space_index, 'start_time' => $firstFree['start'], 'end_time' => $firstFree['end']]) }}"
                                                class="inline-block rounded bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700"
                                            >
                                                Book
                                            </a>
                                        @elseif (auth()->user()->isDriver())
                                            <span class="inline-block rounded bg-slate-700 px-3 py-1 text-xs font-medium text-slate-400">
                                                Full
                                            </span>
                                        @elseif (auth()->user()->isOwner())
                                            <span class="inline-block rounded bg-slate-700 px-3 py-1 text-xs font-medium text-slate-400">
                                                Owner view
                                            </span>
                                        @endif
                                    @else
                                        <a
                                            href="{{ route('login') }}"
                                            class="inline-block rounded bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700"
                                        >
                                            Log in
                                        </a>
                                    @endauth
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-slate-400">
                Each row shows one parking space with its size, status, and today's 15-minute slots. Drivers can book the next free slot directly; guests will be asked to log in.
            </p>
        @endif
    </section>

    @auth
        @if (auth()->user()->isDriver() && $slotGrid !== null)
            @php
                $firstSpaceSlots = $slotGrid['spaces'][0]['slots'] ?? [];
            @endphp

            <section class="mt-8 rounded border border-slate-800 bg-slate-950 p-4 text-slate-100">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">Today's availability</h2>
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <span class="inline-flex items-center gap-1">
                            <span class="inline-block h-3 w-3 rounded-sm bg-emerald-500"></span> Free
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <span class="inline-block h-3 w-3 rounded-sm bg-rose-700"></span> Booked
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <span class="inline-block h-3 w-3 rounded-sm bg-slate-700"></span> Closed / Past
                        </span>
                    </div>
                </div>

                @if (! $slotGrid['is_open'])
                    <p class="rounded bg-slate-900 px-3 py-6 text-center text-sm text-slate-400">
                        This lot is closed today.
                    </p>
                @elseif ($slotGrid['space_count'] === 0)
                    <p class="rounded bg-slate-900 px-3 py-6 text-center text-sm text-slate-400">
                        No spaces configured for this lot yet.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-full border-separate border-spacing-0 text-sm">
                            <thead>
                                <tr>
                                    <th class="sticky left-0 z-10 w-32 border-b border-slate-800 bg-slate-900 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide">
                                        Space
                                    </th>
                                    @foreach ($firstSpaceSlots as $slot)
                                        <th class="border-b border-slate-800 px-2 py-2 text-xs font-medium tabular-nums">
                                            {{ \Illuminate\Support\Str::substr($slot['start'], 11, 5) }}
                                        </th>
                                    @endforeach
                                    <th class="sticky right-0 z-10 w-28 border-b border-slate-800 bg-slate-900 px-2 py-2 text-xs font-semibold uppercase tracking-wide">
                                        Action
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($slotGrid['spaces'] as $space)
                                    @php
                                        $firstFree = null;
                                        foreach ($space['slots'] as $slot) {
                                            if ($slot['status'] === 'free') {
                                                $firstFree = $slot;
                                                break;
                                            }
                                        }
                                    @endphp
                                    <tr>
                                        <td class="sticky left-0 z-10 border-b border-slate-800 bg-slate-900 px-3 py-2 text-xs font-semibold">
                                            {{ $space['label'] }}
                                        </td>
                                        @foreach ($space['slots'] as $slot)
                                            <td @class([
                                                'border-b border-slate-800 px-2 py-2 text-center text-xs tabular-nums',
                                                'bg-emerald-500 text-emerald-950' => $slot['status'] === 'free',
                                                'bg-rose-700 text-rose-50' => $slot['status'] === 'booked',
                                                'bg-slate-700 text-slate-400' => in_array($slot['status'], ['closed', 'past'], true),
                                            ])>
                                                @if ($slot['status'] === 'booked')
                                                    Booked
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="sticky right-0 z-10 border-b border-slate-800 bg-slate-900 px-2 py-2 text-center">
                                            @if ($firstFree !== null)
                                                <a
                                                    href="{{ route('driver.bookings.create', ['parking_lot' => $lot, 'date' => $slotGridDate, 'space_index' => $space['space_index'], 'start_time' => $firstFree['start'], 'end_time' => $firstFree['end']]) }}"
                                                    class="inline-block rounded bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700"
                                                >
                                                    Book
                                                </a>
                                            @else
                                                <span class="inline-block rounded bg-slate-700 px-3 py-1 text-xs font-medium text-slate-400">
                                                    Full
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-3 text-xs text-slate-400">
                        Each Book button pre-selects the next free 15-minute slot for that space on
                        {{ $slotGrid['date'] }} ({{ $slotGrid['open_time'] }}–{{ $slotGrid['close_time'] }}). For drag-to-select multi-hour ranges, open the full picker.
                    </p>
                @endif
            </section>
        @endif
    @endauth

    @php
        $recentReviews = $lot->reviews()->with('driver')->latest()->limit(5)->get();
    @endphp

    @if ($recentReviews->isNotEmpty())
        <section class="mt-8">
            <h2 class="text-lg font-semibold">Recent reviews</h2>
            <ul class="mt-3 space-y-3">
                @foreach ($recentReviews as $review)
                    <li class="rounded border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium">{{ $review->driver?->name ?? 'Anonymous' }}</span>
                            <span class="text-amber-500" aria-label="Rating">
                                @for ($i = 1; $i <= 5; $i++)
                                    <span @class(['text-slate-300 dark:text-slate-600' => $i > $review->rating])>&#9733;</span>
                                @endfor
                            </span>
                        </div>
                        @if ($review->comment)
                            <p class="mt-2 text-sm text-slate-700 dark:text-slate-300">{{ $review->comment }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layout>