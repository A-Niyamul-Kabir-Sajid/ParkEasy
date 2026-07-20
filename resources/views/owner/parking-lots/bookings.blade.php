<x-layout title="Bookings for {{ $parkingLot->name }}">
    <div class="mb-6">
        <a href="{{ route('owner.parking-lots.index') }}" class="text-sm text-[#9ca3af] hover:text-white transition duration-150 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Back to my parking lots
        </a>
    </div>

    <x-parking-lot-summary :lot="$parkingLot">
        <x-slot name="details">
            <div class="mt-4 text-xs text-[#9ca3af] space-y-1">
                <p>Incoming and historical bookings on this lot.</p>
                <p class="font-semibold text-white">
                    Availability: <span class="text-[#10b981]">{{ (int) $parkingLot->available_spots }} / {{ (int) $parkingLot->total_capacity }} spots currently free</span>
                </p>
            </div>
        </x-slot>

        <x-slot name="actions">
            <a href="{{ route('owner.parking-lots.show', $parkingLot) }}"
                class="btn-secondary-custom px-4 py-2 text-xs font-bold">
                <i class="fa-solid fa-circle-info"></i> View lot details
            </a>
        </x-slot>
    </x-parking-lot-summary>

    @if ($bookings->isEmpty())
        <div class="mt-8 rounded-xl border border-dashed border-white/20 bg-white/5 p-8 text-center text-sm text-[#9ca3af]">
            No bookings yet for this lot.
        </div>
    @else
        <div class="mt-8 overflow-x-auto rounded-xl border border-white/10 bg-[#121824]/40">
            <table class="data-table-custom">
                <thead>
                    <tr>
                        <th>Driver</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Duration</th>
                        <th>Total</th>
                        <th>Status</th>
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
                            <td class="font-bold text-white">{{ $booking->driver?->name ?? 'Driver removed' }}</td>
                            <td class="text-xs text-[#9ca3af]">{{ $booking->start_time->format('M j, Y g:i A') }}</td>
                            <td class="text-xs text-[#9ca3af]">{{ $booking->end_time->format('M j, Y g:i A') }}</td>
                            <td class="text-sm font-semibold text-white">{{ number_format($booking->hours(), 1) }} hrs</td>
                            <td class="text-sm font-black text-[#06b6d4]">৳{{ number_format($booking->totalCost(), 2) }}</td>
                            <td>
                                <span class="badge-custom {{ $statusClass }}">
                                    {{ ucfirst($booking->status->name) }}
                                </span>
                            </td>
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