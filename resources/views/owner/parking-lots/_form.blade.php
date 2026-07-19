@csrf
<div class="space-y-5">
    <div>
        <label for="name" class="block font-bold text-xs text-[#9ca3af] tracking-wide uppercase mb-1.5">Lot Name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $lot->name ?? '') }}" required
            class="w-full rounded border border-white/10 bg-[#0b0f19] px-3.5 py-2.5 text-sm text-white focus:border-[#6366f1] focus:ring-0 focus:outline-none" />
    </div>

    <div>
        <label for="description" class="block font-bold text-xs text-[#9ca3af] tracking-wide uppercase mb-1.5">Description <span class="text-gray-500 font-normal">(optional)</span></label>
        <textarea id="description" name="description" rows="3"
            class="w-full rounded border border-white/10 bg-[#0b0f19] px-3.5 py-2.5 text-sm text-white focus:border-[#6366f1] focus:ring-0 focus:outline-none" placeholder="Provide entry instructions, landmarks, security details..."></textarea>
    </div>

    <div>
        <label for="hourly_rate" class="block font-bold text-xs text-[#9ca3af] tracking-wide uppercase mb-1.5">Hourly Rate (BDT / ৳)</label>
        <input id="hourly_rate" name="hourly_rate" type="number" step="0.01" min="0" value="{{ old('hourly_rate', $lot->hourly_rate ?? '30.00') }}" required
            class="w-full rounded border border-white/10 bg-[#0b0f19] px-3.5 py-2.5 text-sm text-white focus:border-[#6366f1] focus:ring-0 focus:outline-none" />
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label for="total_capacity" class="block font-bold text-xs text-[#9ca3af] tracking-wide uppercase mb-1.5">Total Capacity</label>
            <input id="total_capacity" name="total_capacity" type="number" min="1" value="{{ old('total_capacity', $lot->total_capacity ?? 50) }}" required
                class="w-full rounded border border-white/10 bg-[#0b0f19] px-3.5 py-2.5 text-sm text-white focus:border-[#6366f1] focus:ring-0 focus:outline-none" />
        </div>
        <div>
            <label for="available_spots" class="block font-bold text-xs text-[#9ca3af] tracking-wide uppercase mb-1.5">Available Spots</label>
            <input id="available_spots" name="available_spots" type="number" min="0" value="{{ old('available_spots', $lot->available_spots ?? 0) }}" required
                class="w-full rounded border border-white/10 bg-[#0b0f19] px-3.5 py-2.5 text-sm text-white focus:border-[#6366f1] focus:ring-0 focus:outline-none" />
        </div>
    </div>

    <div>
        <label for="default_space_size" class="block font-bold text-xs text-[#9ca3af] tracking-wide uppercase mb-1.5">Default Space Size</label>
        @php
            $sizeOptions = [
                'compact' => 'Compact (motorcycle / small car)',
                'standard' => 'Standard (sedan)',
                'large' => 'Large (SUV / van)',
                'oversize' => 'Oversize (truck / bus)',
            ];
            $currentSize = old('default_space_size', $lot->default_space_size ?? 'standard');
        @endphp
        <select id="default_space_size" name="default_space_size"
            class="w-full rounded border border-white/10 bg-[#0b0f19] px-3.5 py-2.5 text-sm text-white focus:border-[#6366f1] focus:ring-0 focus:outline-none">
            @foreach ($sizeOptions as $value => $label)
                <option value="{{ $value }}" @selected($currentSize === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <p class="mt-1.5 text-xs text-gray-500">
            This default sizing will apply to all spaces initially. You can configure individual spaces later.
        </p>
    </div>
</div>