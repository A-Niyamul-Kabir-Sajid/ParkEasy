<x-layout title="Bookings for Space #{{ $space->space_index }}">
    <div class="mb-4">
        <a href="{{ route('owner.parking-lots.show', $parkingLot) }}" class="text-sm text-slate-600 hover:underline dark:text-slate-400">
            &larr; Back to {{ $parkingLot->name }}
        </a>
    </div>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">
                Space #{{ $space->space_index }}
                <span class="ml-2 text-sm font-normal uppercase text-slate-500 dark:text-slate-400">
                    ({{ $space->size }})
                </span>
            </h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Bookings on space #{{ $space->space_index }} at
                <a href="{{ route('owner.parking-lots.show', $parkingLot) }}" class="underline">{{ $parkingLot->name }}</a>.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('owner.parking-lots.spaces.edit', ['parking_lot' => $parkingLot, 'space' => $space]) }}"
                class="rounded border border-slate-300 px-3 py-1.5 text-sm underline dark:border-slate-700">
                Edit space
            </a>
            <a href="{{ route('owner.parking-lots.bookings', $parkingLot) }}"
                class="rounded border border-slate-300 px-3 py-1.5 text-sm underline dark:border-slate-700">
                All lot bookings
            </a>
        </div>
    </div>

    @if ($bookings->isEmpty())
        <div class="rounded border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
            No bookings yet for space #{{ $space->space_index }}.
        </div>
    @else
        <div class="overflow-x-auto rounded border border-slate-200 dark:border-slate-800">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <tr>
                        <th class="px-4 py-2 font-medium">#</th>
                        <th class="px-4 py-2 font-medium">Driver</th>
                        <th class="px-4 py-2 font-medium">Start</th>
                        <th class="px-4 py-2 font-medium">End</th>
                        <th class="px-4 py-2 font-medium">Duration</th>
                        <th class="px-4 py-2 font-medium">Total</th>
                        <th class="px-4 py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bookings as $booking)
                        @php
                            $statusStyles = match ($booking->status) {
                                App\Enums\BookingStatus::Active => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100',
                                App\Enums\BookingStatus::Cancelled => 'bg-rose-100 text-rose-800 dark:bg-rose-900 dark:text-rose-100',
                                App\Enums\BookingStatus::Completed => 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
                                default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
                            };
                        @endphp
                        <tr class="border-t border-slate-200 dark:border-slate-800">
                            <td class="px-4 py-2">#{{ $booking->id }}</td>
                            <td class="px-4 py-2">{{ $booking->driver?->name ?? 'Driver removed' }}</td>
                            <td class="px-4 py-2">{{ $booking->start_time->format('M j, Y g:i A') }}</td>
                            <td class="px-4 py-2">{{ $booking->end_time->format('M j, Y g:i A') }}</td>
                            <td class="px-4 py-2">{{ number_format($booking->hours(), 1) }} h</td>
                            <td class="px-4 py-2">&#2547;{{ number_format($booking->totalCost(), 2) }}</td>
                            <td class="px-4 py-2">
                                <span class="inline-flex rounded px-2 py-0.5 text-xs font-medium {{ $statusStyles }}">
                                    {{ ucfirst($booking->status->name) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $bookings->links() }}
        </div>
    @endif
</x-layout>
