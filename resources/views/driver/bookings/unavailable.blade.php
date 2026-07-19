<x-layout title="No spots available">
    <div class="mb-6">
        <a href="{{ route('parking-lots.show', $parkingLot) }}" class="text-sm text-[#9ca3af] hover:text-white transition duration-150 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Back to {{ $parkingLot->name }}
        </a>
    </div>

    <x-parking-lot-summary :lot="$parkingLot" title="No spots available right now">
        <x-slot name="details">
            <div class="mt-4 rounded-lg bg-rose-500/10 border border-rose-500/20 p-4 text-sm text-rose-400 font-semibold flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>All {{ (int) $parkingLot->total_capacity }} spots at {{ $parkingLot->name }} are currently occupied. Please check back later or pick a different lot.</span>
            </div>
        </x-slot>

        <x-slot name="actions">
            <div class="mt-4">
                <a href="{{ route('parking-lots.browse') }}" class="btn-primary-custom px-5 py-2.5 text-xs font-bold">
                    <i class="fa-solid fa-magnifying-glass"></i> Browse other lots
                </a>
            </div>
        </x-slot>
    </x-parking-lot-summary>
</x-layout>