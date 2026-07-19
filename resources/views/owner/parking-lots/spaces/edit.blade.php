<x-layout title="Edit space #{{ $space->space_index }}">
    <div class="mx-auto max-w-md">
        <div class="mb-4">
            <a href="{{ route('owner.parking-lots.show', $lot) }}" class="text-sm text-slate-600 hover:underline dark:text-slate-400">
                &larr; Back to {{ $lot->name }}
            </a>
        </div>

        <x-parking-lot-summary :lot="$lot" :title="'Edit space #'.$space->space_index">
            <x-slot name="details">
                <p class="mb-6 text-sm text-slate-600 dark:text-slate-400">{{ $lot->name }}</p>
            </x-slot>
        </x-parking-lot-summary>

        <form method="POST" action="{{ route('owner.parking-lots.spaces.update', ['parking_lot' => $lot, 'space' => $space]) }}" class="space-y-4">
            @method('PUT')
            @csrf

            <div>
                <label for="size" class="mb-1 block text-sm font-medium">Size</label>
                @php
                    $sizeOptions = [
                        'compact' => 'Compact (motorcycle / small car)',
                        'standard' => 'Standard (sedan)',
                        'large' => 'Large (SUV / van)',
                        'oversize' => 'Oversize (truck / bus)',
                    ];
                    $currentSize = old('size', $space->size);
                @endphp
                <select id="size" name="size" required
                    class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900">
                    @foreach ($sizeOptions as $value => $label)
                        <option value="{{ $value }}" @selected($currentSize === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="mb-1 block text-sm font-medium">Status</label>
                <select id="status" name="status" required
                    class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900">
                    <option value="{{ \App\Enums\ParkingSpaceStatus::Open->value }}" @selected((int) old('status', $space->status->value) === \App\Enums\ParkingSpaceStatus::Open->value)>
                        {{ \App\Enums\ParkingSpaceStatus::Open->name }}
                    </option>
                    <option value="{{ \App\Enums\ParkingSpaceStatus::Maintenance->value }}" @selected((int) old('status', $space->status->value) === \App\Enums\ParkingSpaceStatus::Maintenance->value)>
                        {{ \App\Enums\ParkingSpaceStatus::Maintenance->name }}
                    </option>
                </select>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Maintenance hides this space from drivers until you reopen it.
                </p>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('owner.parking-lots.show', $lot) }}" class="text-sm underline">Cancel</a>
                <button type="submit" class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-slate-300">
                    Save changes
                </button>
            </div>
        </form>
    </div>
</x-layout>