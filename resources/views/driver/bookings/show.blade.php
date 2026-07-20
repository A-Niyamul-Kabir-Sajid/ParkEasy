<x-layout title="Booking #{{ $booking->booking_id }}">
    <div class="mb-6">
        <a href="{{ route('driver.bookings.index') }}" class="text-sm text-[#9ca3af] hover:text-white transition duration-150 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Back to my bookings
        </a>
    </div>

    @php
        $statusClass = match ($booking->status) {
            App\Enums\BookingStatus::Active => 'badge-success',
            App\Enums\BookingStatus::Cancelled => 'badge-danger',
            App\Enums\BookingStatus::Completed => 'badge-info',
            default => 'badge-warning',
        };
    @endphp

    <div>
        <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-white/5">
            <div>
                <h1 class="text-2xl font-black text-white">Booking Details</h1>
                @if ($booking->parkingLot)
                    <p class="mt-1 text-sm text-[#9ca3af]">
                        Parking Lot: <a href="{{ route('parking-lots.show', $booking->parkingLot) }}" class="text-[#6366f1] hover:underline font-bold">{{ $booking->parkingLot->name }}</a>
                    </p>
                @else
                    <p class="mt-1 text-sm text-gray-500">Lot removed</p>
                @endif
            </div>
            <span class="badge-custom {{ $statusClass }} text-sm py-1 px-3">
                {{ ucfirst($booking->status->name) }}
            </span>
        </div>

        <dl class="mt-8 grid gap-4 sm:grid-cols-2">
            <div class="rounded-lg border border-white/5 bg-white/5 p-4">
                <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold flex items-center gap-1.5 mb-1">
                    <i class="fa-regular fa-calendar-check text-[#6366f1]"></i> Entry Time
                </dt>
                <dd class="text-sm font-bold text-white">{{ $booking->start_time->format('M j, Y g:i A') }}</dd>
            </div>
            <div class="rounded-lg border border-white/5 bg-white/5 p-4">
                <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold flex items-center gap-1.5 mb-1">
                    <i class="fa-regular fa-calendar-xmark text-[#6366f1]"></i> Exit Time
                </dt>
                <dd class="text-sm font-bold text-white">{{ $booking->end_time->format('M j, Y g:i A') }}</dd>
            </div>
            <div class="rounded-lg border border-white/5 bg-white/5 p-4">
                <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold flex items-center gap-1.5 mb-1">
                    <i class="fa-regular fa-clock text-[#06b6d4]"></i> Reserved Duration
                </dt>
                <dd class="text-sm font-bold text-white">{{ number_format($booking->hours(), 1) }} hours</dd>
            </div>
            <div class="rounded-lg border border-white/5 bg-white/5 p-4">
                <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-square-parking text-[#6366f1]"></i> Space
                </dt>
                <dd class="text-sm font-bold text-white">{{ $booking->space_label }}</dd>
            </div>
            <div class="rounded-lg border border-white/5 bg-white/5 p-4">
                <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-coins text-[#06b6d4]"></i> Total Paid Amount
                </dt>
                <dd class="text-base font-black text-[#06b6d4]">৳{{ number_format($booking->totalCost(), 2) }}</dd>
            </div>
        </dl>

        @if ($booking->isCancellable())
            <form method="POST" action="{{ route('driver.bookings.cancel', $booking) }}" class="mt-8"
                onsubmit="return confirm('Cancel this booking? The spot will be released.');">
                @csrf
                <button type="submit" class="btn-secondary-custom border-[#ef4444]/30 hover:border-[#ef4444] text-[#ef4444] hover:text-white px-5 py-2.5 text-xs font-bold transition duration-150">
                    <i class="fa-solid fa-ban"></i> Cancel Booking & Release Spot
                </button>
            </form>
        @elseif ($booking->status === App\Enums\BookingStatus::Cancelled)
            <div class="mt-8 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 p-4 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-info"></i>
                This booking has been cancelled.
            </div>
        @else
            <div class="mt-8 rounded-lg bg-white/5 border border-white/10 text-[#9ca3af] p-4 text-xs font-medium flex items-center gap-2">
                <i class="fa-solid fa-circle-info text-[#6366f1]"></i>
                This booking is already active or past and cannot be cancelled.
            </div>
        @endif

        @php
            $canReview = $booking->status === App\Enums\BookingStatus::Completed
                && $booking->parkingLot !== null
                && $booking->review === null;
        @endphp

        @if ($canReview)
            <div class="mt-8 rounded-xl border border-amber-500/20 bg-amber-500/10 p-5 text-amber-400 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="text-sm font-bold text-white flex items-center gap-1.5">
                        <i class="fa-solid fa-star"></i> Review Experience
                    </h3>
                    <p class="text-xs text-[#9ca3af] mt-1">
                        How was your parking experience at {{ $booking->parkingLot->name }}?
                    </p>
                </div>
                <a href="{{ route('driver.reviews.create', $booking->parkingLot) }}"
                    class="btn-primary-custom bg-amber-500 hover:bg-amber-600 text-black px-4 py-2 text-xs font-bold transition shrink-0">
                    <i class="fa-solid fa-pen-to-square"></i> Leave a review
                </a>
            </div>
        @endif
    </div>
</x-layout>