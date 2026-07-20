<x-layout title="Pay for booking #{{ $booking->id }}">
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
            App\Enums\BookingStatus::PendingPayment => 'badge-warning',
        };
    @endphp

    <div>
        <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-white/5">
            <div>
                <h1 class="text-2xl font-black text-white">Confirm &amp; Pay</h1>
                @if ($booking->parkingLot)
                    <p class="mt-1 text-sm text-[#9ca3af]">
                        Parking Lot: <a href="{{ route('parking-lots.show', $booking->parkingLot) }}" class="text-[#6366f1] hover:underline font-bold">{{ $booking->parkingLot->name }}</a>
                    </p>
                @else
                    <p class="mt-1 text-sm text-gray-500">Lot removed</p>
                @endif
            </div>
            <span class="badge-custom {{ $statusClass }} text-sm py-1 px-3">
                Awaiting Payment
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
                    <i class="fa-regular fa-clock text-[#06b6d4]"></i> Duration
                </dt>
                <dd class="text-sm font-bold text-white">{{ number_format($hours, 2) }} hours</dd>
            </div>
            <div class="rounded-lg border border-white/5 bg-white/5 p-4">
                <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-square-parking text-[#6366f1]"></i> Space #
                </dt>
                <dd class="text-sm font-bold text-white">{{ $booking->space_label }}</dd>
            </div>
            @if ($parkingLot)
                <div class="rounded-lg border border-white/5 bg-white/5 p-4">
                    <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold flex items-center gap-1.5 mb-1">
                        <i class="fa-solid fa-coins text-[#06b6d4]"></i> Hourly Rate
                    </dt>
                    <dd class="text-sm font-bold text-white">৳{{ number_format((float) $parkingLot->hourly_rate, 2) }}</dd>
                </div>
            @endif
            <div class="rounded-lg border border-[#06b6d4]/30 bg-[#06b6d4]/10 p-4">
                <dt class="text-[10px] uppercase tracking-wider text-[#06b6d4] font-semibold flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-receipt"></i> Amount Due
                </dt>
                <dd class="text-2xl font-black text-[#06b6d4]">৳{{ number_format($total, 2) }}</dd>
            </div>
        </dl>

        <div class="mt-8 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-400 p-4 text-xs font-semibold flex items-start gap-2">
            <i class="fa-solid fa-circle-info mt-0.5 shrink-0"></i>
            <div>
                Your slot is reserved while you complete payment. If you cancel,
                the slot is released without affecting lot availability.
            </div>
        </div>

        <div class="mt-8 flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('driver.bookings.pay.store', $booking) }}">
                @csrf
                <button type="submit" class="btn-primary-custom px-6 py-2.5 text-xs font-bold">
                    <i class="fa-solid fa-credit-card"></i> Pay ৳{{ number_format($total, 2) }}
                </button>
            </form>

            <form method="POST" action="{{ route('driver.bookings.cancel', $booking) }}"
                  onsubmit="return confirm('Cancel this pending booking? The slot will be released.');">
                @csrf
                <button type="submit" class="btn-secondary-custom border-[#ef4444]/30 hover:border-[#ef4444] text-[#ef4444] hover:text-white px-5 py-2.5 text-xs font-bold transition duration-150">
                    <i class="fa-solid fa-ban"></i> Cancel &amp; Release Slot
                </button>
            </form>
        </div>
    </div>
</x-layout>