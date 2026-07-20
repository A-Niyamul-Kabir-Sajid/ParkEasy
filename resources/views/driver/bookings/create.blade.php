<x-layout title="Book {{ $parkingLot->name }}">
    <div class="mb-6">
        <a href="{{ route('parking-lots.show', $parkingLot) }}" class="text-sm text-[#9ca3af] hover:text-white transition duration-150 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Back to {{ $parkingLot->name }}
        </a>
    </div>

    <h1 class="text-2xl font-bold text-white mb-6">
        Book a spot
        <span class="text-[#9ca3af] font-normal text-base">at {{ $parkingLot->name }}</span>
    </h1>

    <x-parking-lot-summary :lot="$parkingLot">
        <x-slot name="details">
            <div class="mt-4 text-xs text-[#9ca3af] space-y-1.5">
                <p class="font-semibold text-white">Rate: <span class="text-[#06b6d4]">৳{{ number_format((float) $parkingLot->hourly_rate, 2) }} / hour</span></p>
                <p>
                    Availability: <span class="text-[#10b981] font-semibold">{{ (int) $parkingLot->available_spots }} / {{ (int) $parkingLot->total_capacity }} spots free</span>
                </p>
                <p>
                    Operating hours:
                    @if ($isOpen && $window)
                        <span class="text-white font-semibold">{{ $window[0]->format('H:i') }} – {{ $window[1]->format('H:i') }}</span>
                    @else
                        <span class="text-[#ef4444] font-semibold">Closed today</span>
                    @endif
                </p>
            </div>
        </x-slot>

        <x-slot name="actions">
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <a href="{{ route('parking-lots.show', $parkingLot) }}" class="btn-secondary-custom px-4 py-2 text-xs font-bold">
                    Cancel
                </a>
            </div>
        </x-slot>
    </x-parking-lot-summary>

    <form method="POST" action="{{ route('driver.bookings.store', $parkingLot) }}" id="booking-form" class="mt-8 space-y-6">
        @csrf

        <div class="flex flex-wrap items-center gap-4">
            <div>
                <label for="date" class="block font-bold text-xs text-[#9ca3af] uppercase mb-1.5">Reservation Date</label>
                <input
                    type="date"
                    id="date"
                    name="date"
                    value="{{ old('date', $defaultDate) }}"
                    min="{{ $defaultDate }}"
                    required
                    class="rounded border border-white/10 bg-[#0b0f19] px-3 py-2 text-sm text-white focus:border-[#6366f1] focus:ring-0"
                >
                @error('date')
                    <p class="mt-1 text-xs text-[#ef4444]">{{ $message }}</p>
                @enderror
            </div>
            <div class="text-xs text-[#9ca3af] bg-white/5 border border-white/10 rounded-lg p-3 max-w-sm flex items-start gap-2">
                <i class="fa-solid fa-circle-info text-[#6366f1] mt-0.5 shrink-0"></i>
                <div>
                    <p class="font-bold text-white mb-0.5">How to Select Slots:</p>
                    <p>Click any green cell to start, then drag to select a range. Or click the <span class="font-bold text-[#6366f1]">Book</span> button on the right.</p>
                </div>
            </div>
        </div>

        <div id="slot-picker" data-lot-id="{{ $parkingLot->id }}" data-slot-url="{{ route('driver.bookings.slots', $parkingLot) }}" data-store-url="{{ route('driver.bookings.store', $parkingLot) }}" @if (! empty($prefill['space_index'])) data-prefill-space="{{ (int) $prefill['space_index'] }}" data-prefill-start="{{ $prefill['start_time'] }}" data-prefill-end="{{ $prefill['end_time'] }}" @endif class="overflow-hidden rounded-xl border border-white/10 bg-[#121824]/40">
            <div id="slot-picker-scroll" class="max-h-[420px] overflow-y-auto">
                <table class="w-full border-separate border-spacing-0 text-xs">
                    <thead id="slot-picker-head" class="sticky top-0 z-20 bg-[#121824]">
                        <tr id="slot-picker-header-row">
                            <th class="sticky left-0 z-30 w-32 border-b border-white/10 bg-[#121824] px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-[#9ca3af]">
                                Space Index
                            </th>
                        </tr>
                    </thead>
                    <tbody id="slot-picker-body">
                        <tr>
                            <td colspan="2" class="px-3 py-12 text-center text-[#9ca3af]">
                                <i class="fa-solid fa-spinner animate-spin mr-1"></i> Loading slots grid…
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div id="slot-picker-hscroll" class="overflow-x-auto border-t border-white/10">
                <div id="slot-picker-hscroll-inner" class="h-2"></div>
            </div>
            <div id="slot-picker-legend" class="flex flex-wrap items-center gap-4 border-t border-white/10 px-4 py-3 text-xs bg-[#121824]/80">
                <span class="inline-flex items-center gap-1.5 text-[#9ca3af]">
                    <span class="inline-block h-3.5 w-3.5 rounded bg-[#275f46] border border-[#275f46]/30"></span> Free
                </span>
                <span class="inline-flex items-center gap-1.5 text-[#9ca3af]">
                    <span class="inline-block h-3.5 w-3.5 rounded bg-rose-700 border border-rose-800"></span> Booked
                </span>
                <span class="inline-flex items-center gap-1.5 text-[#9ca3af]">
                    <span class="inline-block h-3.5 w-3.5 rounded bg-[#6366f1] border border-[#6366f1]/30"></span> Selected
                </span>
                <span class="inline-flex items-center gap-1.5 text-[#9ca3af]">
                    <span class="inline-block h-3.5 w-3.5 rounded bg-slate-700 border border-slate-800"></span> Closed / Past
                </span>
            </div>
        </div>

        <input type="hidden" name="space_index" id="space_index" value="{{ old('space_index', $prefill['space_index']) }}">
        <input type="hidden" name="start_time" id="start_time" value="{{ old('start_time', $prefill['start_time']) }}">
        <input type="hidden" name="end_time" id="end_time" value="{{ old('end_time', $prefill['end_time']) }}">

        @error('space_index')
            <p class="text-xs text-[#ef4444] font-semibold">{{ $message }}</p>
        @enderror
        @error('start_time')
            <p class="text-xs text-[#ef4444] font-semibold">{{ $message }}</p>
        @enderror
        @error('end_time')
            <p class="text-xs text-[#ef4444] font-semibold">{{ $message }}</p>
        @enderror

        <div id="selection-summary" class="rounded-lg border border-[#6366f1]/20 bg-[#6366f1]/10 px-4 py-3 text-sm text-[#f3f4f6]">
            <span class="text-[#9ca3af] font-semibold flex items-center gap-1.5">
                <i class="fa-solid fa-square-check text-[#6366f1]"></i> No slot selected.
            </span>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" id="confirm-booking" disabled
                    class="btn-primary-custom px-6 py-2.5 text-xs font-bold disabled:opacity-50 disabled:cursor-not-allowed">
                Confirm Booking
            </button>
            <a href="{{ route('parking-lots.show', $parkingLot) }}" class="text-xs text-[#9ca3af] hover:text-white font-semibold transition duration-150">
                Cancel
            </a>
        </div>
    </form>

    <style>
        #slot-picker table { table-layout: fixed; }
        #slot-picker th,
        #slot-picker td {
            min-width: 56px;
            text-align: center;
            border-right: 1px solid rgba(255, 255, 255, 0.08);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        #slot-picker th.time-col,
        #slot-picker td.time-cell {
            min-width: 64px;
            padding: 8px 4px;
            font-variant-numeric: tabular-nums;
            background-color: #0b0f19;
            color: #9ca3af;
        }
        #slot-picker tbody tr:hover td.space-label { color: white; }
        #slot-picker td.space-label {
            text-align: left;
            padding: 8px 12px;
            background-color: #121824;
            font-weight: 700;
            color: #f3f4f6;
        }
        #slot-picker td.cell-free { background-color: #275f46; color: #f1f5f9; cursor: pointer; }
        #slot-picker td.cell-free:hover { background-color: #1a4a35; }
        #slot-picker td.cell-booked { background-color: rgba(239, 68, 68, 0.8); color: #fff; cursor: not-allowed; }
        #slot-picker td.cell-closed, #slot-picker td.cell-past { background-color: rgba(255,255,255,0.05); color: #6b7280; cursor: not-allowed; }
        #slot-picker td.cell-selected { background-color: #6366f1; color: white; }
        #slot-picker td.cell-in-range { background-color: rgba(99, 102, 241, 0.4); color: white; }
        #slot-picker button.row-book {
            width: 100%;
            background-color: #6366f1;
            color: white;
            padding: 4px 6px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 11px;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
        }
        #slot-picker button.row-book:hover { background-color: #4f46e5; }
        #slot-picker button.row-book:disabled { background-color: rgba(255,255,255,0.05); color: #6b7280; cursor: not-allowed; }
        #slot-picker td.action-col { background-color: #121824; padding: 4px; }
    </style>
</x-layout>