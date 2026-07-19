<x-layout title="New parking lot">
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 pb-2 border-b border-white/5">
            <h1 class="text-2xl font-black text-white">List a New Parking Lot</h1>
            <p class="text-xs text-[#9ca3af] mt-1">
                Your lot will be marked as <strong class="text-amber-400">pending</strong> until it passes administrator verification.
            </p>
        </div>

        <form method="POST" action="{{ route('owner.parking-lots.store') }}" class="space-y-6">
            @method('POST')
            @include('owner.parking-lots._map_picker')

            <div class="mt-6 bg-[#0b0f19]/30 rounded-xl border border-white/5 p-5">
                @include('owner.parking-lots._form')
            </div>

            <div class="flex items-center justify-between mt-8 pt-4 border-t border-white/5">
                <a href="{{ route('owner.parking-lots.index') }}" class="text-xs text-[#9ca3af] hover:text-white font-semibold transition">Cancel</a>
                <button type="submit" class="btn-primary-custom px-5 py-2.5 text-xs font-bold">
                    <i class="fa-solid fa-paper-plane"></i> Submit for Verification
                </button>
            </div>
        </form>
    </div>
</x-layout>