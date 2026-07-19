<x-layout title="Edit parking lot">
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 pb-2 border-b border-white/5">
            <h1 class="text-2xl font-black text-white">Edit Parking Lot</h1>
            <p class="text-xs text-[#9ca3af] mt-1">Update details, default spaces, or rates for this listing.</p>
        </div>

        <form method="POST" action="{{ route('owner.parking-lots.update', $lot) }}" class="space-y-6">
            @method('PUT')
            @include('owner.parking-lots._map_picker', ['lot' => $lot])

            <div class="mt-6 bg-[#0b0f19]/30 rounded-xl border border-white/5 p-5">
                @include('owner.parking-lots._form')
            </div>

            <div class="flex items-center justify-between mt-8 pt-4 border-t border-white/5">
                <a href="{{ route('owner.parking-lots.show', $lot) }}" class="text-xs text-[#9ca3af] hover:text-white font-semibold transition">Cancel</a>
                <button type="submit" class="btn-primary-custom px-5 py-2.5 text-xs font-bold">
                    <i class="fa-solid fa-floppy-disk"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</x-layout>