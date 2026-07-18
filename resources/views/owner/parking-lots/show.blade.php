<x-layout title="{{ $lot->name }}">
    <div class="mb-4">
        <a href="{{ route('owner.parking-lots.index') }}" class="text-sm text-slate-600 hover:underline dark:text-slate-400">
            &larr; Back to my parking lots
        </a>
    </div>

    {{-- Lot summary header --}}
    <article class="mb-6 rounded border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">{{ $lot->name }}</h1>
                @if ($lot->description)
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $lot->description }}</p>
                @endif
                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                    Located at {{ number_format((float) $lot->latitude, 6) }}, {{ number_format((float) $lot->longitude, 6) }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $statusStyles = match ($lot->verification_status) {
                        \App\Enums\ParkingLotVerificationStatus::Verified => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100',
                        \App\Enums\ParkingLotVerificationStatus::Rejected => 'bg-rose-100 text-rose-800 dark:bg-rose-900 dark:text-rose-100',
                        default => 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-100',
                    };
                @endphp
                <span class="inline-flex rounded px-2 py-1 text-xs font-medium {{ $statusStyles }}">
                    {{ $lot->verification_status->name }}
                </span>
                <span class="inline-flex rounded bg-slate-200 px-2 py-1 text-xs font-medium text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                    &#2547;{{ number_format((float) $lot->hourly_rate, 2) }}/hr
                </span>
                <span class="inline-flex rounded bg-slate-200 px-2 py-1 text-xs font-medium text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                    Capacity {{ (int) $lot->available_spots }} / {{ (int) $lot->total_capacity }}
                </span>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('owner.parking-lots.bookings', $lot) }}" class="text-sm underline">All bookings</a>
            <a href="{{ route('owner.parking-lots.edit', $lot) }}" class="text-sm underline">Edit lot</a>
        </div>
    </article>

    {{-- Per-space rows --}}
    <section class="mb-8">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Parking spaces</h2>
            <span class="text-xs text-slate-500 dark:text-slate-400">
                Default size: <span class="font-medium uppercase">{{ $lot->default_space_size }}</span>
            </span>
        </div>

        @if ($lot->spaces->isEmpty())
            <div class="rounded border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                No spaces yet. Increase the lot's capacity to materialise spaces.
            </div>
        @else
            <div class="space-y-3">
                @foreach ($lot->spaces as $space)
                    @php
                        $spaceBookings = $spaceBookings[$space->space_index] ?? collect();
                        $statusStyles = match ($space->status) {
                            \App\Enums\ParkingSpaceStatus::Maintenance => 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-100',
                            default => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100',
                        };
                    @endphp
                    <div class="rounded border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded bg-slate-900 text-sm font-semibold text-white dark:bg-slate-100 dark:text-slate-900">
                                    #{{ $space->space_index }}
                                </span>
                                <div>
                                    <p class="text-sm font-medium">Space #{{ $space->space_index }}</p>
                                    <p class="text-xs uppercase text-slate-500 dark:text-slate-400">
                                        @if ($space->size === null || $space->size === $lot->default_space_size)
                                            <span>{{ $space->size ?? $lot->default_space_size }}</span>
                                            <span class="ml-1 rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-medium normal-case text-slate-600 dark:bg-slate-700 dark:text-slate-300">inherits default</span>
                                        @else
                                            <span>{{ $space->size }}</span>
                                            <span class="ml-1 text-[10px] normal-case text-slate-400">overrides default</span>
                                        @endif
                                    </p>
                                    @if ($space->hourly_rate !== null)
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            &#2547;{{ number_format((float) $space->hourly_rate, 2) }}/hr
                                        </p>
                                    @else
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            &#2547;{{ number_format((float) $lot->hourly_rate, 2) }}/hr <span class="text-[10px] text-slate-400">inherits default</span>
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <span class="inline-flex rounded px-2 py-0.5 text-xs font-medium {{ $statusStyles }}">
                                {{ $space->status->name }}
                            </span>
                        </div>

                        {{-- Per-space booking box --}}
                        <div class="mt-3 rounded border border-slate-200 bg-slate-50 p-3 text-xs dark:border-slate-700 dark:bg-slate-800/50">
                            @if ($spaceBookings->isEmpty())
                                <p class="text-slate-500 dark:text-slate-400">No active bookings on this space.</p>
                            @else
                                <ul class="space-y-1">
                                    @foreach ($spaceBookings as $booking)
                                        <li class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-medium">#{{ $booking->id }}</span>
                                            <span class="text-slate-600 dark:text-slate-300">
                                                {{ $booking->start_time->format('M j, H:i') }}
                                                &rarr;
                                                {{ $booking->end_time->format('H:i') }}
                                                ({{ (int) $booking->start_time->diffInMinutes($booking->end_time) }} min)
                                            </span>
                                            <span class="text-slate-500 dark:text-slate-400">{{ $booking->status->name }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-end gap-2 text-sm">
                            <a href="{{ route('owner.parking-lots.spaces.bookings', ['parking_lot' => $lot, 'space' => $space]) }}" class="underline">Bookings</a>
                            <a href="{{ route('owner.parking-lots.spaces.edit', ['parking_lot' => $lot, 'space' => $space]) }}" class="underline">Edit</a>
                            <form method="POST"
                                  action="{{ route('owner.parking-lots.spaces.destroy', ['parking_lot' => $lot, 'space' => $space]) }}"
                                  class="inline"
                                  onsubmit="return confirm('Delete space #{{ $space->space_index }}? Bookings on this space must be cleared first.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 underline">Delete</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Global bookings table --}}
    <section>
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Recent bookings</h2>
            <a href="{{ route('owner.parking-lots.bookings', $lot) }}" class="text-sm underline">View all</a>
        </div>

        @if ($lot->bookings->isEmpty())
            <div class="rounded border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                No bookings yet.
            </div>
        @else
            <div class="overflow-x-auto rounded border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <tr>
                            <th class="px-4 py-2 font-medium">#</th>
                            <th class="px-4 py-2 font-medium">Space</th>
                            <th class="px-4 py-2 font-medium">Driver</th>
                            <th class="px-4 py-2 font-medium">Start</th>
                            <th class="px-4 py-2 font-medium">End</th>
                            <th class="px-4 py-2 font-medium">Status</th>
                            <th class="px-4 py-2 font-medium text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lot->bookings as $booking)
                            <tr class="border-t border-slate-200 dark:border-slate-800">
                                <td class="px-4 py-2">#{{ $booking->id }}</td>
                                <td class="px-4 py-2">#{{ (int) $booking->space_index }}</td>
                                <td class="px-4 py-2">{{ $booking->driver->name ?? '—' }}</td>
                                <td class="px-4 py-2">{{ $booking->start_time->format('M j, H:i') }}</td>
                                <td class="px-4 py-2">{{ $booking->end_time->format('M j, H:i') }}</td>
                                <td class="px-4 py-2">
                                    <span class="inline-flex rounded bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                                        {{ $booking->status->name }}
                                    </span>
                                </td>
                                <td class="px-4 py-2 text-right">&#2547;{{ number_format((float) $booking->totalCost(), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layout>