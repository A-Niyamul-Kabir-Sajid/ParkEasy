@props([
    'lot',
    'title' => null,
    'subheading' => null,
])

@php
    $avg = $lot->averageRating();
    $count = $lot->reviewCount();
    $statusStyles = match ($lot->verification_status ?? null) {
        \App\Enums\ParkingLotVerificationStatus::Verified => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100',
        \App\Enums\ParkingLotVerificationStatus::Rejected => 'bg-rose-100 text-rose-800 dark:bg-rose-900 dark:text-rose-100',
        default => 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-100',
    };
@endphp

<article class="rounded border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 flex flex-col h-full" style="min-height: 500px;">
    <!-- Section 1: Name and Managed by; actions slot rendered to the right -->
    <div class="flex-1 p-6">
        <div class="flex items-start justify-between gap-4">
            <div class="flex-1">
                <h1 class="text-2xl font-semibold">{{ $title ?? $lot->name }}</h1>

                @if ($subheading)
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                        {{ $subheading }}
                    </p>
                @elseif ($lot->owner)
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                        Managed by {{ $lot->owner->name }}
                    </p>
                @endif
            </div>

            <div class="flex-none">
                {!! $actions ?? '' !!}
            </div>
        </div>
    </div>

    <!-- Section 2: Status -->
    <div class="flex-1 p-6">
        <span class="inline-flex rounded px-2 py-1 text-xs font-medium {{ $statusStyles }}">
            {{ $lot->verification_status?->name ?? 'Unknown' }}
        </span>
    </div>

    <!-- Section 3: Reviews -->
    <div class="flex-1 p-6">
        @if ($avg !== null)
            <div class="flex items-center gap-2 text-sm">
                <span class="text-amber-500" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                <span class="font-medium">{{ number_format($avg, 1) }}</span>
                <span class="text-slate-600 dark:text-slate-400">
                    ({{ $count }} {{ \Illuminate\Support\Str::plural('review', $count) }})
                </span>
            </div>
        @endif
    </div>

    <!-- Section 4: Description or Empty -->
    <div class="flex-1 p-6">
        @if ($lot->description)
            <p class="text-sm leading-relaxed text-slate-700 dark:text-slate-300">
                {{ $lot->description }}
            </p>
        @endif
    </div>

    <!-- Section 5: Hourly rate and Capacity -->
    <div class="flex-1 p-6">
        {!! $details ?? '' !!}
    </div>
</article>
