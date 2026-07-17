@php
    /** @var \App\Models\ParkingLot $lot */
    $lot = $lot ?? null;
    $overrides = $lot?->operatingHours()->orderBy('date')->get() ?? collect();
    $openDefault = old('default_open_time', $lot?->default_open_time?->format('H:i') ?? '06:00');
    $closeDefault = old('default_close_time', $lot?->default_close_time?->format('H:i') ?? '23:00');
@endphp

<div class="mt-8 space-y-6 border-t border-slate-200 pt-6 dark:border-slate-800">
    <div>
        <h2 class="text-lg font-semibold">Operating hours</h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
            Set the default open/close time, and add custom hours for holidays or events.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div>
            <label for="default_open_time" class="block text-sm font-medium">Default opens at</label>
            <input
                type="time"
                id="default_open_time"
                name="default_open_time"
                value="{{ $openDefault }}"
                class="mt-1 block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
            >
            @error('default_open_time')
                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="default_close_time" class="block text-sm font-medium">Default closes at</label>
            <input
                type="time"
                id="default_close_time"
                name="default_close_time"
                value="{{ $closeDefault }}"
                class="mt-1 block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
            >
            @error('default_close_time')
                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>
    </div>

    @if ($lot !== null)
        <div class="space-y-3">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                Date-specific overrides
            </h3>

            @if ($overrides->isEmpty())
                <p class="text-xs text-slate-500 dark:text-slate-400">No overrides yet. Below you can add one.</p>
            @else
                <ul class="divide-y divide-slate-200 rounded border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                    @foreach ($overrides as $override)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm">
                            <span class="font-mono">{{ $override->date?->toDateString() }}</span>
                            <span>
                                @if ($override->is_closed)
                                    <span class="rounded bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700 dark:bg-rose-950 dark:text-rose-300">Closed</span>
                                @else
                                    {{ \Illuminate\Support\Str::substr((string) $override->effectiveOpenTime(), 0, 5) }} – {{ \Illuminate\Support\Str::substr((string) $override->effectiveCloseTime(), 0, 5) }}
                                @endif
                            </span>
                            <form method="POST" action="{{ route('owner.parking-lots.hours.destroy', [$lot, $override->id]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-300 dark:hover:bg-rose-950">Remove</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('owner.parking-lots.hours.store', $lot) }}" class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                @csrf
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium uppercase text-slate-500">Date</label>
                    <input type="date" name="date" min="{{ now()->toDateString() }}" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-medium uppercase text-slate-500">Open</label>
                    <input type="time" name="open_time" class="mt-1 block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-medium uppercase text-slate-500">Close</label>
                    <input type="time" name="close_time" class="mt-1 block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900">
                </div>
                <div class="flex flex-col justify-end">
                    <label class="flex items-center gap-2 text-xs">
                        <input type="hidden" name="is_closed" value="0">
                        <input type="checkbox" name="is_closed" value="1" class="rounded border-slate-300">
                        Closed all day
                    </label>
                    <button type="submit" class="mt-2 rounded bg-slate-900 px-3 py-2 text-xs font-medium text-white hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900">Add override</button>
                </div>
            </form>
            @error('open_time')
                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>
    @else
        <p class="text-xs text-slate-500 dark:text-slate-400">
            Per-date overrides can be added once the lot is created.
        </p>
    @endif
</div>