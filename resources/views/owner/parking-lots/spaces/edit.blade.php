<x-layout title="Edit space #{{ $space->space_number }}">
    <div class="mx-auto max-w-md">
        <div class="mb-6">
            <a href="{{ route('owner.parking-lots.show', $lot) }}" class="text-sm text-[#9ca3af] hover:text-white transition duration-150 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> Back to {{ $lot->name }}
            </a>
        </div>

        <x-parking-lot-summary :lot="$lot" :title="'Edit Space #' . $space->space_number">
            <x-slot name="details">
                <p class="mt-1 text-xs text-[#9ca3af]">Parking Lot: <strong class="text-white">{{ $lot->name }}</strong></p>
            </x-slot>
        </x-parking-lot-summary>

        <form method="POST" action="{{ route('owner.parking-lots.spaces.update', ['parking_lot' => $lot, 'space' => $space]) }}" class="mt-8 space-y-5 bg-white/5 border border-white/10 rounded-xl p-5">
            @method('PUT')
            @csrf

            <div>
                <label for="size" class="block font-bold text-xs text-[#9ca3af] tracking-wide uppercase mb-1.5">Space Size</label>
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
                    class="w-full rounded border border-white/10 bg-[#0b0f19] px-3.5 py-2.5 text-sm text-white focus:border-[#6366f1] focus:ring-0 focus:outline-none">
                    @foreach ($sizeOptions as $value => $label)
                        <option value="{{ $value }}" @selected($currentSize === $value)>{{ $label }}</option>
                    @endforeach
                </select>

                @php
                    $typeOptions = [
                        'standard' => 'Standard',
                        'compact'   => 'Compact',
                        'large'     => 'Large',
                        'oversize'  => 'Oversize',
                    ];
                    $currentType = old('type', $space->type ?? 'standard');
                @endphp
                <label for="type" class="block font-bold text-xs text-[#9ca3af] tracking-wide uppercase mb-1.5">Space Type</label>
                <select id="type" name="type" required
                    class="w-full rounded border border-white/10 bg-[#0b0f19] px-3.5 py-2.5 text-sm text-white focus:border-[#6366f1] focus:ring-0 focus:outline-none">
                    @foreach ($typeOptions as $value => $label)
                        <option value="{{ $value }}" @selected($currentType === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="block font-bold text-xs text-[#9ca3af] tracking-wide uppercase mb-1.5">Space Status</label>
                <select id="status" name="status" required
                    class="w-full rounded border border-white/10 bg-[#0b0f19] px-3.5 py-2.5 text-sm text-white focus:border-[#6366f1] focus:ring-0 focus:outline-none">
                    <option value="{{ \App\Enums\ParkingSpaceStatus::Open->value }}" @selected((int) old('status', $space->status->value) === \App\Enums\ParkingSpaceStatus::Open->value)>
                        {{ \App\Enums\ParkingSpaceStatus::Open->name }}
                    </option>
                    <option value="{{ \App\Enums\ParkingSpaceStatus::Maintenance->value }}" @selected((int) old('status', $space->status->value) === \App\Enums\ParkingSpaceStatus::Maintenance->value)>
                        {{ \App\Enums\ParkingSpaceStatus::Maintenance->name }}
                    </option>
                </select>
                <p class="mt-1.5 text-xs text-gray-500">
                    Maintenance hides this space from drivers until it is set back to Open.
                </p>
            </div>

            <div class="flex items-center justify-between mt-8 pt-4 border-t border-white/5">
                <a href="{{ route('owner.parking-lots.show', $lot) }}" class="text-xs text-[#9ca3af] hover:text-white font-semibold transition">Cancel</a>
                <button type="submit" class="btn-primary-custom px-5 py-2.5 text-xs font-bold">
                    <i class="fa-solid fa-floppy-disk"></i> Save Space Changes
                </button>
            </div>
        </form>
    </div>
</x-layout>