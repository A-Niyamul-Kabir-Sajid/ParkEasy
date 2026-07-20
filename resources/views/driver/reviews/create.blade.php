<x-layout title="Leave a review">
    <div class="mb-6">
        <a href="{{ route('parking-lots.show', $parkingLot) }}" class="text-sm text-[#9ca3af] hover:text-white transition duration-150 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Back to {{ $parkingLot->name }}
        </a>
    </div>

    <x-parking-lot-summary :lot="$parkingLot" title="Leave a review">
        <x-slot name="details">
            <p class="mt-1 text-xs text-[#9ca3af]">
                You completed a booking at
                <a href="{{ route('parking-lots.show', $parkingLot) }}" class="font-bold text-[#6366f1] hover:underline">{{ $parkingLot->name }}</a>.
                Tell other drivers what you thought about your experience.
            </p>
        </x-slot>
    </x-parking-lot-summary>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-[#ef4444]/30 bg-[#ef4444]/10 p-4 text-[#ef4444]">
            <ul class="list-disc space-y-1 pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('driver.reviews.store', $parkingLot) }}" class="mt-8 space-y-6">
        @csrf
        <input type="hidden" name="parking_lot_id" value="{{ $parkingLot->lot_id }}">

        <fieldset>
            <legend class="block font-bold text-xs text-[#9ca3af] tracking-wide uppercase">Select Rating</legend>
            <div class="mt-2 flex items-center gap-2" x-data="{ rating: {{ old('rating', 5) }} }">
                @for ($i = 1; $i <= 5; $i++)
                    <label class="cursor-pointer text-3xl">
                        <input
                            type="radio"
                            name="rating"
                            value="{{ $i }}"
                            class="sr-only"
                            @checked(old('rating', 5) == $i)
                            x-on:click="rating = {{ $i }}"
                        >
                        <span x-bind:class="rating >= {{ $i }} ? 'text-amber-400 filter drop-shadow-[0_0_6px_rgba(245,158,11,0.5)]' : 'text-white/10'" class="transition duration-150">&#9733;</span>
                    </label>
                @endfor
            </div>
        </fieldset>

        <div>
            <label for="comment" class="block font-bold text-xs text-[#9ca3af] tracking-wide uppercase mb-1.5">Comment <span class="text-gray-500 font-normal">(optional)</span></label>
            <textarea
                id="comment"
                name="comment"
                rows="4"
                maxlength="1000"
                class="mt-1 w-full rounded-md border border-white/10 bg-white/5 px-3 py-2 text-sm text-white focus:border-[#6366f1] focus:ring-[#6366f1]"
                placeholder="How was your parking experience? Safe, secure, spacious, easy to locate?"
            >{{ old('comment') }}</textarea>
        </div>

        <div class="flex items-center justify-between mt-8 pt-4 border-t border-white/5">
            <a href="{{ route('parking-lots.show', $parkingLot) }}" class="text-xs text-[#9ca3af] hover:text-white font-semibold transition duration-150">Cancel</a>
            <button type="submit" class="btn-primary-custom px-5 py-2.5 text-xs font-bold">
                <i class="fa-solid fa-paper-plane"></i> Submit Review
            </button>
        </div>
    </form>
</x-layout>