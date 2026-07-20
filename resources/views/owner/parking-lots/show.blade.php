<x-layout title="{{ $lot->name }}">
    <div class="mb-6">
        <a href="{{ route('owner.parking-lots.index') }}" class="text-sm text-[#9ca3af] hover:text-white transition duration-150 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Back to my parking lots
        </a>
    </div>

    {{-- Lot summary header --}}
    <x-parking-lot-summary :lot="$lot">
        <x-slot name="details">
            <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                <div class="rounded-lg border border-white/5 bg-white/5 p-3.5">
                    <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Hourly rate</dt>
                    <dd class="mt-1 text-lg font-black text-[#06b6d4]">&#2547;{{ number_format((float) $lot->hourly_rate, 2) }}/hr</dd>
                </div>
                <div class="rounded-lg border border-white/5 bg-white/5 p-3.5">
                    <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Capacity</dt>
                    <dd class="mt-1 text-sm font-semibold text-white">{{ (int) $lot->available_spots }} / {{ (int) $lot->total_capacity }}</dd>
                </div>
                <div class="rounded-lg border border-white/5 bg-white/5 p-3.5 sm:col-span-2">
                    <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Location coordinates</dt>
                    <dd class="mt-1 text-sm font-medium text-[#f3f4f6]">{{ number_format((float) $lot->latitude, 6) }}, {{ number_format((float) $lot->longitude, 6) }}</dd>
                </div>
            </dl>
        </x-slot>

        <x-slot name="actions">
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <a href="{{ route('owner.parking-lots.bookings', $lot) }}" class="btn-secondary-custom px-4 py-2 text-xs font-bold">
                    <i class="fa-solid fa-receipt"></i> All Bookings
                </a>
                <a href="{{ route('owner.parking-lots.edit', $lot) }}" class="btn-primary-custom px-4 py-2 text-xs font-bold">
                    <i class="fa-solid fa-pen-to-square"></i> Edit Lot
                </a>
            </div>
        </x-slot>
    </x-parking-lot-summary>

@session('warning')
    <div class="mb-4 rounded-lg bg-amber-100 border border-amber-400 text-amber-800 px-4 py-3">
        {{ $value }}
    </div>
@endsession

    {{-- Per-space rows --}}
    <section class="mb-10 mt-10">
        <div class="mb-4 flex items-center justify-between pb-2 border-b border-white/5">
            <h2 class="text-lg font-bold text-white flex items-center gap-1.5">
                <i class="fa-solid fa-table-cells text-[#06b6d4]"></i> Parking Spaces
            </h2>
            <span class="text-xs text-[#9ca3af] font-semibold">
                Default size: <span class="font-bold text-white uppercase">{{ $lot->default_space_size }}</span>
            </span>
        </div>

        @if ($lot->spaces->isEmpty())
            <div class="rounded-xl border border-dashed border-white/20 bg-white/5 p-8 text-center text-sm text-[#9ca3af]">
                <i class="fa-solid fa-triangle-exclamation text-xl text-amber-500 mb-1 block"></i>
                No spaces yet. Increase the lot's capacity to materialise spaces.
            </div>
        @else
            <div class="space-y-4">
                @foreach ($lot->spaces as $space)
                    @php
                        $spaceBookings = $spaceBookings[$space->space_index] ?? collect();
                        $statusClass = match ($space->status) {
                            \App\Enums\ParkingSpaceStatus::Maintenance => 'badge-warning',
                            default => 'badge-success',
                        };
                    @endphp
                    <div class="rounded-xl border border-white/10 bg-white/5 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-[#6366f1]/15 border border-[#6366f1]/20 text-sm font-extrabold text-[#6366f1] filter drop-shadow-[0_0_8px_rgba(99,102,241,0.2)]">
                                    #{{ $space->space_index }}
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-white">Space #{{ $space->space_index }}</p>
                                    <p class="text-xs uppercase text-[#9ca3af] mt-0.5">
                                        @if ($space->size === null || $space->size === $lot->default_space_size)
                                            <span class="text-white font-semibold">{{ $space->size ?? $lot->default_space_size }}</span>
                                            <span class="ml-1 text-[10px] text-gray-500 font-semibold lowercase">(inherits default)</span>
                                        @else
                                            <span class="text-white font-semibold">{{ $space->size }}</span>
                                            <span class="ml-1 text-[10px] text-gray-500 font-semibold lowercase">(overrides default)</span>
                                        @endif
                                    </p>
                                    @if ($space->hourly_rate !== null)
                                        <p class="text-xs text-[#06b6d4] font-semibold mt-0.5">
                                            &#2547;{{ number_format((float) $space->hourly_rate, 2) }}/hr
                                        </p>
                                    @else
                                        <p class="text-xs text-gray-500 font-medium mt-0.5">
                                            &#2547;{{ number_format((float) $lot->hourly_rate, 2) }}/hr <span class="text-[9px] text-gray-600">(inherits default)</span>
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <span class="badge-custom {{ $statusClass }}">
                                {{ $space->status->name }}
                            </span>
                        </div>

                        {{-- Per-space booking box --}}
                        <div class="mt-4 rounded-lg border border-white/5 bg-[#0b0f19]/40 p-4 text-xs">
                            @if ($spaceBookings->isEmpty())
                                <p class="text-[#9ca3af] flex items-center gap-1.5">
                                    <i class="fa-regular fa-circle-check text-emerald-500"></i> No active bookings on this space.
                                </p>
                            @else
                                <ul class="space-y-2">
                                    @foreach ($spaceBookings as $booking)
                                        <li class="flex flex-wrap items-center justify-between gap-2 border-b border-white/5 pb-1.5 last:border-0 last:pb-0">
                                            <span class="font-bold text-white">Booking #{{ $booking->id }}</span>
                                            <span class="text-[#9ca3af] tabular-nums flex items-center gap-1">
                                                <i class="fa-regular fa-clock text-xs text-[#06b6d4]"></i>
                                                {{ $booking->start_time->format('M j, H:i') }}
                                                &rarr;
                                                {{ $booking->end_time->format('H:i') }}
                                                ({{ (int) $booking->start_time->diffInMinutes($booking->end_time) }} min)
                                            </span>
                                            <span class="badge-custom badge-success py-0.5 px-1.5 text-[9px]">{{ $booking->status->name }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-end gap-3 text-xs">
                            <a href="{{ route('owner.parking-lots.spaces.bookings', ['parking_lot' => $lot, 'space' => $space]) }}" class="text-[#6366f1] hover:underline font-bold transition">
                                <i class="fa-solid fa-receipt text-xs mr-0.5"></i> Bookings
                            </a>
                            <a href="{{ route('owner.parking-lots.spaces.edit', ['parking_lot' => $lot, 'space' => $space]) }}" class="ml-2 text-[#06b6d4] hover:underline font-bold transition">
                                <i class="fa-solid fa-pen-to-square text-xs mr-0.5"></i> Edit
                            </a>
                            <form method="POST"
                                  action="{{ route('owner.parking-lots.spaces.destroy', ['parking_lot' => $lot, 'space' => $space]) }}"
                                  class="inline"
                                  onsubmit="return confirm('Delete space #{{ $space->space_index }}? Bookings on this space must be cleared first.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="ml-2 text-[#ef4444] hover:underline font-bold transition bg-transparent border-none cursor-pointer">
                                    <i class="fa-solid fa-trash-can text-xs mr-0.5"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Global bookings table --}}
    <section class="mt-10">
        <div class="mb-4 flex items-center justify-between pb-2 border-b border-white/5">
            <h2 class="text-lg font-bold text-white flex items-center gap-1.5">
                <i class="fa-solid fa-clock-rotate-left text-[#06b6d4]"></i> Recent Bookings Log
            </h2>
            <a href="{{ route('owner.parking-lots.bookings', $lot) }}" class="text-xs text-[#6366f1] hover:underline font-bold transition">
                View All Bookings <i class="fa-solid fa-chevron-right text-[9px] ml-0.5"></i>
            </a>
        </div>

        @if ($lot->bookings->isEmpty())
            <div class="rounded-xl border border-dashed border-white/20 bg-white/5 p-6 text-center text-sm text-[#9ca3af]">
                No bookings logged yet.
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-white/10 bg-[#121824]/40">
                <table class="data-table-custom">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Space</th>
                            <th>Driver</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Status</th>
                            <th class="text-right">Earnings</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lot->bookings as $booking)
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
                                <td class="font-semibold text-white">#{{ (int) $booking->space_index }}</td>
                                <td class="text-white">{{ $booking->driver->name ?? '—' }}</td>
                                <td class="text-xs text-[#9ca3af]">{{ $booking->start_time->format('M j, H:i') }}</td>
                                <td class="text-xs text-[#9ca3af]">{{ $booking->end_time->format('M j, H:i') }}</td>
                                <td>
                                    <span class="badge-custom {{ $statusClass }}">
                                        {{ $booking->status->name }}
                                    </span>
                                </td>
                                <td class="text-right font-black text-[#06b6d4]">&#2547;{{ number_format((float) $booking->totalCost(), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layout>