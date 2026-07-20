@props([
    'lot',
    'title' => null,
    'subheading' => null,
])

@php
    $avg = $lot->averageRating();
    $count = $lot->reviewCount();
    
    // Status custom colors
    $statusClass = match ($lot->verification_status ?? null) {
        \App\Enums\ParkingLotVerificationStatus::Verified => 'badge-success',
        \App\Enums\ParkingLotVerificationStatus::Rejected => 'badge-danger',
        default => 'badge-warning',
    };
@endphp

<article class="glass-card lot-card flex flex-col justify-between h-full p-6 transition-all duration-300 hover:-translate-y-1 hover:shadow-2xl">
    <div>
        <!-- Card Header -->
        <div class="lot-card-header flex justify-between items-start mb-3 gap-2">
            <h3 class="lot-title text-lg font-bold text-white leading-tight">
                {{ $title ?? $lot->name }}
            </h3>
            
            @if ($avg !== null)
                <div class="rating-badge flex items-center gap-1 shrink-0 bg-amber-500/10 text-amber-400 text-xs font-bold px-2 py-1 rounded-md">
                    <i class="fa-solid fa-star text-xs"></i>
                    <span>{{ number_format($avg, 1) }}</span>
                </div>
            @endif
        </div>

        <!-- Rating + review count row (only when reviews exist) -->
        @if ($count > 0)
            <div class="mt-2 flex items-center gap-1 text-xs text-[#9ca3af]">
                <i class="fa-solid fa-star text-amber-400"></i>
                <span class="font-bold text-white">{{ number_format((float) $avg, 1) }}</span>
                <span>({{ $count }} {{ $count === 1 ? 'review' : 'reviews' }})</span>
            </div>
        @endif

        <!-- Address/Subtitle -->
        <div class="lot-address flex items-center gap-2 text-sm text-[#9ca3af] mb-4">
            <i class="fa-solid fa-map-marker-alt text-[#06b6d4]"></i>
            <span class="truncate">
                @if ($subheading)
                    {{ $subheading }}
                @elseif ($lot->owner)
                    Managed by {{ $lot->owner->name }}
                @else
                    {{ $lot->address ?? 'No address provided' }}
                @endif
            </span>
        </div>

        <!-- Status Badge -->
        <div class="mb-4">
            <span class="badge-custom {{ $statusClass }}">
                {{ $lot->verification_status?->name ?? 'Pending' }}
            </span>
        </div>

        <!-- Description -->
        @if ($lot->description)
            <p class="text-sm text-[#9ca3af] leading-relaxed mb-6 line-clamp-3">
                {{ $lot->description }}
            </p>
        @endif
    </div>

    <div>
        <!-- Details & Footer -->
        <div class="lot-details-grid grid grid-cols-2 gap-3 bg-white/5 p-3 rounded-lg border border-white/5 mb-4">
            <div class="detail-item flex flex-col">
                <span class="label text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Capacity</span>
                <span class="value text-sm font-bold text-[#f3f4f6]">{{ (int) $lot->total_capacity }} Spots</span>
            </div>
            <div class="detail-item flex flex-col">
                <span class="label text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Available</span>
                <span class="value text-sm font-bold text-[#10b981]">{{ (int) $lot->available_spots }} Spots</span>
            </div>
        </div>

        @isset($details)
            {!! $details !!}
        @endisset

        <div class="lot-card-footer flex justify-between items-center pt-4 border-t border-white/5">
            <div class="lot-rate-display flex flex-col">
                <span class="rate-val text-lg font-black text-[#06b6d4]">৳{{ number_format((float) $lot->hourly_rate, 2) }}</span>
                <span class="rate-label text-[10px] text-gray-500 font-semibold">per hour</span>
            </div>

            <div class="flex-none">
                {!! $actions ?? '' !!}
            </div>
        </div>
    </div>
</article>
