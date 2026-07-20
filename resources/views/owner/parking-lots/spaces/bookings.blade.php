<x-layout title="Bookings for Space #{{ $space->space_number }}">
    <div class="mb-6">
        <a href="{{ route('owner.parking-lots.show', $parkingLot) }}" class="text-sm text-[#9ca3af] hover:text-white transition duration-150 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Back to {{ $parkingLot->name }}
        </a>
    </div>

    <x-parking-lot-summary :lot="$parkingLot" :title="'Space #' . $space->space_number">
        <x-slot name="details">
            <div class="mt-4 text-xs text-[#9ca3af]">
                Bookings specifically on space #{{ $space->space_number }} at
                <a href="{{ route('owner.parking-lots.show', $parkingLot) }}" class="font-bold text-[#6366f1] hover:underline">{{ $parkingLot->name }}</a>.
            </div>
        </x-slot>

        <x-slot name="actions">
            <div class="flex items-center gap-3">
                <a href="{{ route('owner.parking-lots.spaces.edit', ['parking_lot' => $parkingLot, 'space' => $space]) }}"
                    class="btn-secondary-custom px-4 py-2 text-xs font-bold">
                    <i class="fa-solid fa-pen-to-square"></i> Edit Space
                </a>
                <a href="{{ route('owner.parking-lots.bookings', $parkingLot) }}"
                    class="btn-primary-custom px-4 py-2 text-xs font-bold">
                    <i class="fa-solid fa-receipt"></i> All Lot Bookings
                </a>
            </div>
        </x-slot>
    </x-parking-lot-summary>

    @if ($bookings->isEmpty())
        <div class="mt-8 rounded-xl border border-dashed border-white/20 bg-white/5 p-8 text-center text-sm text-[#9ca3af]">
            No bookings logged yet for space #{{ $space->space_number }}.
        </div>
    @else
        <div class="mt-8 overflow-x-auto rounded-xl border border-white/10 bg-[#121824]/40">
            <table class="data-table-custom">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Driver</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th class="text-right">Total Cost</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bookings as $booking)
                        @php
                            $statusClass = match ($booking->status) {
                                App\Enums\BookingStatus::Active => 'badge-success',
                                App\Enums\BookingStatus::Cancelled => 'badge-danger',
                                App\Enums\BookingStatus::Completed => 'badge-info',
                                default => 'badge-warning',
                            };
                        @endphp
                        <tr>
                            <td class="font-bold text-white">#{{ $booking->id }}</td>
                            <td class="text-white">{{ $booking->driver?->name ?? 'Driver removed' }}</td>
                            <td class="text-xs text-[#9ca3af]">{{ $booking->start_time->format('M j, Y g:i A') }}</td>
                            <td class="text-xs text-[#9ca3af]">{{ $booking->end_time->format('M j, Y g:i A') }}</td>
                            <td class="text-sm font-semibold text-white">{{ number_format($booking->hours(), 1) }} hrs</td>
                            <td>
                                <span class="badge-custom {{ $statusClass }}">
                                    {{ ucfirst($booking->status->name) }}
                                </span>
                            </td>
                            <td class="text-right font-black text-[#06b6d4]">&#2547;{{ number_format($booking->totalCost(), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $bookings->links() }}
        </div>
    @endif
</x-layout>
