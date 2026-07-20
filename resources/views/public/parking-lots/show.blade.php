<x-layout title="{{ $lot->name }}">
    <div class="mb-6">
        <a href="{{ route('parking-lots.browse') }}" class="text-sm text-[#9ca3af] hover:text-white transition duration-150 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Back to browse
        </a>
    </div>

    <x-parking-lot-summary :lot="$lot">
        <x-slot name="details">
            <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                <div class="rounded-lg border border-white/5 bg-white/5 p-3.5">
                    <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Hourly rate</dt>
                    <dd class="mt-1 text-lg font-black text-[#06b6d4]">৳{{ number_format((float) $lot->hourly_rate, 2) }}</dd>
                </div>
                <div class="rounded-lg border border-white/5 bg-white/5 p-3.5">
                    <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Latitude</dt>
                    <dd class="mt-1 text-sm font-medium text-[#f3f4f6]">{{ $lot->latitude }}</dd>
                </div>
                <div class="rounded-lg border border-white/5 bg-white/5 p-3.5">
                    <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Capacity</dt>
                    <dd id="lot-available-spots" class="mt-1 text-sm font-semibold text-[#10b981]">{{ (int) $lot->available_spots }} / {{ (int) $lot->total_capacity }}</dd>
                </div>
                <div class="rounded-lg border border-white/5 bg-white/5 p-3.5">
                    <dt class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Longitude</dt>
                    <dd class="mt-1 text-sm font-medium text-[#f3f4f6]">{{ $lot->longitude }}</dd>
                </div>
            </dl>
        </x-slot>

        <x-slot name="actions">
            <div class="flex flex-wrap items-center gap-3">
                @auth
                    @if (auth()->user()->isDriver())
                        @if ((int) $lot->available_spots > 0)
                            <button
                                type="button"
                                onclick="window.location='{{ route('driver.bookings.create', $lot) }}'"
                                class="btn-primary-custom px-5 py-2.5 text-xs font-bold"
                            >
                                <i class="fa-solid fa-credit-card"></i> Book Spot
                            </button>
                        @else
                            <span class="badge-custom badge-danger">
                                No spots available
                            </span>
                        @endif
                        <a href="{{ route('driver.bookings.index') }}" class="text-xs text-[#9ca3af] hover:text-white underline font-semibold transition duration-150">
                            My bookings
                        </a>
                    @elseif (auth()->user()->isOwner())
                        <a href="{{ route('owner.parking-lots.bookings', $lot) }}" class="btn-primary-custom px-5 py-2.5 text-xs font-bold">
                            <i class="fa-solid fa-list-check"></i> View bookings
                        </a>
                    @else
                        <span class="text-xs text-[#9ca3af]">Bookings are only available to drivers.</span>
                    @endif
                @else
                    <div class="flex flex-wrap items-center gap-3">
                        <form action="{{ route('login') }}" method="GET" class="m-0">
                            <button
                                type="submit"
                                class="btn-primary-custom px-5 py-2.5 text-xs font-bold"
                            >
                                <i class="fa-solid fa-square-parking"></i> Book Spot
                            </button>
                        </form>
                        <span class="text-xs text-[#9ca3af] font-semibold">
                            <i class="fa-solid fa-circle-info"></i> Log in to book this spot
                        </span>
                    </div>
                @endauth
            </div>
        </x-slot>
    </x-parking-lot-summary>

    <script>
        // Expose a minimal lot object for map updates
        window.__parkingLotInfo = {!! json_encode([
            'id' => $lot->id,
            'name' => $lot->name,
            'latitude' => $lot->latitude,
            'longitude' => $lot->longitude,
            'hourly_rate' => $lot->hourly_rate,
            'total_capacity' => $lot->total_capacity,
            'available_spots' => $lot->available_spots,
            'show_url' => route('parking-lots.show', $lot),
        ]) !!};
            // Reviews: load more handler
            (function () {
                const btn = document.getElementById('load-more-reviews');
                if (!btn) return;
                let page = 2;
                btn.addEventListener('click', async () => {
                    btn.disabled = true;
                    try {
                        const url = new URL('{{ route('parking-lots.reviews', $lot) }}', window.location.origin);
                        url.searchParams.set('page', page);
                        url.searchParams.set('per_page', 5);
                        const res = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
                        if (!res.ok) throw new Error('Failed');
                        const data = await res.json();
                        if (!data.reviews || data.reviews.length === 0) {
                            btn.textContent = 'No more reviews';
                            return;
                        }
                        const ul = document.querySelector('section.mt-8 ul');
                        data.reviews.forEach(r => {
                            const li = document.createElement('li');
                            li.className = 'rounded-lg border border-white/5 bg-white/5 p-4';
                            li.innerHTML = `<div class="flex items-center justify-between text-sm"><span class="font-bold text-white">${escapeHtml(r.driver)}</span><span class="text-amber-400"><i class="fa-solid fa-star text-xs mr-0.5"></i>${r.rating}</span></div>${r.comment?`<p class="mt-2 text-xs text-[#9ca3af]">${escapeHtml(r.comment)}</p>`:''}`;
                            ul.appendChild(li);
                        });
                        page += 1;
                    } catch (e) {
                        console.error(e);
                        alert('Unable to load more reviews');
                    } finally { btn.disabled = false; }
                });

                function escapeHtml(s) { return String(s||'').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"})[c]); }
            })();
    </script>
    
    <div class="mt-6 flex gap-3">
        <button
            type="button"
            data-toggle-map
            data-lot-latitude="{{ $lot->latitude }}"
            data-lot-longitude="{{ $lot->longitude }}"
            data-lot-id="{{ $lot->id }}"
            class="btn-secondary-custom px-4 py-2 text-xs font-semibold"
        >
            <i class="fa-solid fa-map-location-dot text-[#6366f1]"></i> Show on map
        </button>
    </div>

    <div data-map-container data-map-endpoint="{{ route('parking-lots.map-data') }}" data-csrf="{{ csrf_token() }}" class="mt-4 hidden w-full overflow-hidden rounded-lg border border-white/10 bg-[#121824]/50" style="height: 420px;"></div>
    <div data-map-empty class="mt-4 hidden w-full rounded-lg border border-dashed border-white/20 bg-white/5 px-4 py-8 text-center text-sm text-[#9ca3af]">No parking lots available.</div>

    {{-- Ensure parking map scripts are available even when using a custom trigger button above. Hidden instance pushes scripts. --}}
    <div class="hidden">
        <x-parking-map-toggle />
    </div>

    @php
        $spacesByIndex = $spaces->keyBy('space_number');
        $firstFreeSlot = null;
        foreach ($slotGrid['spaces'] as $space) {
            foreach ($space['slots'] as $slot) {
                if ($slot['status'] === 'free') {
                    $firstFreeSlot = [
                        'space_index' => $space['space_index'],
                        'start' => $slot['start'],
                        'end' => $slot['end'],
                    ];
                    break 2;
                }
            }
        }
    @endphp
    
    <section class="mt-10 rounded-xl border border-white/10 bg-white/5 p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-table-cells text-[#06b6d4]"></i> Parking Spaces Grid
                </h2>
                <p class="text-xs text-[#9ca3af] mt-1">Check availability by selecting date/time ranges.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs">
                <div class="flex items-center gap-2">
                    <label for="slot-grid-date-input" class="text-[#9ca3af] font-semibold">Date</label>
                    <input
                        id="slot-grid-date-input"
                        name="date"
                        type="date"
                        value="{{ $selectedDate }}"
                        onchange="loadSlotGrid(this.value)"
                        class="rounded border border-white/10 bg-[#0b0f19] px-2.5 py-1 text-white focus:border-[#6366f1] focus:ring-0 text-xs"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <label for="slot-grid-row-count" class="text-[#9ca3af] font-semibold">Rows</label>
                    <select id="slot-grid-row-count" onchange="setSlotGridRowCount(this.value)" class="rounded border border-white/10 bg-[#0b0f19] px-2.5 py-1 pr-8 text-white appearance-none focus:border-[#6366f1] focus:ring-0 text-xs">
                        <option value="5">5</option>
                        <option value="10" selected>10</option>
                        <option value="20">20</option>
                        <option value="all">All</option>
                    </select>
                    <div id="slot-grid-pager" class="ml-2 inline-flex items-center gap-1">
                        <button id="slot-grid-prev" type="button" class="btn-secondary-custom px-2 py-1 text-xs disabled:opacity-50">&larr;</button>
                        <span id="slot-grid-page-display" class="font-bold px-1.5 text-white">1</span>
                        <button id="slot-grid-next" type="button" class="btn-secondary-custom px-2 py-1 text-xs">&rarr;</button>
                    </div>
                </div>
                <span id="slot-grid-loading" class="hidden text-sm text-[#06b6d4] font-semibold"><i class="fa-solid fa-spinner animate-spin"></i></span>
            </div>
        </div>
        
        <div class="flex flex-wrap items-center gap-4 text-xs mb-5 py-2 border-y border-white/5">
            <span class="inline-flex items-center gap-1.5 text-[#9ca3af]">
                <span class="inline-block h-3.5 w-3.5 rounded bg-[#275f46] border border-[#275f46]/30"></span> Free Slot
            </span>
            <span class="inline-flex items-center gap-1.5 text-[#9ca3af]">
                <span class="inline-block h-3.5 w-3.5 rounded bg-rose-700 border border-rose-800"></span> Booked Slot
            </span>
            <span class="inline-flex items-center gap-1.5 text-[#9ca3af]">
                <span class="inline-block h-3.5 w-3.5 rounded bg-slate-700 border border-slate-800"></span> Closed / Past
            </span>
        </div>

        <div id="slot-grid-scroll-container" data-slot-endpoint="{{ route('parking-lots.slots', $lot) }}" data-store-url-template="{{ route('driver.bookings.store', $lot) }}" class="overflow-x-auto overflow-y-auto mt-4 rounded-lg border border-white/10 bg-[#121824]/40">
            <table id="slot-grid-table" class="border-separate border-spacing-0 text-xs w-full" style="width: max-content;">
                <thead>
                    <tr>
                        <th class="sticky left-0 top-0 z-30 border-r border-white/10 bg-[#121824] px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-[#9ca3af]" style="width: 192px; min-width: 192px; border-bottom-width: 2px;">
                            Space Index
                        </th>
                        @foreach ($slotGrid['spaces'][0]['slots'] ?? [] as $slot)
                            <th class="sticky top-0 z-20 border-r border-white/10 bg-[#121824] px-2 py-3 text-center text-xs font-bold uppercase tracking-wider text-[#9ca3af] tabular-nums" style="width: 60px; min-width: 60px; border-bottom-width: 2px;">
                                {{ \Illuminate\Support\Str::substr($slot['start'], 11, 5) }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($slotGrid['spaces'] as $space)
                        @php
                            $spaceInfo = $spacesByIndex[$space['space_index']] ?? null;
                            $firstFree = null;
                            foreach ($space['slots'] as $slot) {
                                if ($slot['status'] === 'free') {
                                    $firstFree = $slot;
                                    break;
                                }
                            }
                        @endphp
                        <tr class="hover:bg-white/5 transition duration-150">
                            <td class="sticky left-0 z-10 border-r border-white/10 bg-[#121824] px-4 py-3 text-xs font-bold text-white" style="width: 192px; min-width: 192px; border-bottom-width: 1px;">
                                <div>{{ $space['label'] }}</div>
                                <div class="mt-1 text-[10px] text-[#9ca3af] font-medium">
                                    Size: {{ ucfirst((string) ($spaceInfo?->size ?? 'standard')) }} · {{ $spaceInfo?->status?->label() ?? 'Open' }}
                                </div>
                            </td>

                            @foreach ($space['slots'] as $slot)
                                <td @class([
                                    'border-r border-white/10 px-2 py-3 text-center text-xs font-semibold tabular-nums',
                                    'bg-rose-700/80 text-rose-100 border-b border-white/10' => $slot['status'] === 'booked',
                                    'bg-slate-700/80 text-[#9ca3af] border-b border-white/10' => in_array($slot['status'], ['closed', 'past'], true),
                                ]) style="@if ($slot['status'] === 'free')background-color: #275f46; color: #f1f5f9; border-bottom: 1px solid rgba(255,255,255,0.1);@endif width: 60px; min-width: 60px;">
                                    @if ($slot['status'] === 'booked')
                                        Booked
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex justify-end">
            @if ($firstFreeSlot)
                @auth
                    @if (auth()->user()->isDriver())
                        <button
                            id="slot-grid-book-button"
                            type="button"
                            class="inline-block ajax-book-btn rounded bg-[#6366f1] hover:bg-[#4f46e5] px-4 py-2 text-xs font-bold text-white transition duration-150 shadow-md"
                            data-create-url="{{ route('driver.bookings.create', $lot) }}"
                            data-date="{{ $selectedDate }}"
                            data-space-index="{{ $firstFreeSlot['space_index'] }}"
                            data-start="{{ $firstFreeSlot['start'] }}"
                            data-end="{{ $firstFreeSlot['end'] }}"
                        >
                            Book first available slot
                        </button>
                    @else
                        <span class="inline-block rounded bg-white/5 border border-white/10 px-4 py-2 text-xs font-bold text-[#9ca3af]">Not a driver</span>
                    @endif
                @else
                    <form action="{{ route('login') }}" method="GET" class="m-0">
                        <button type="submit" class="inline-block rounded bg-[#6366f1] hover:bg-[#4f46e5] px-4 py-2 text-xs font-bold text-white transition duration-150 shadow-md">Log in to book</button>
                    </form>
                @endauth
            @else
                <span class="inline-block rounded bg-slate-700 px-4 py-2 text-xs font-bold text-slate-400">No available slots</span>
            @endif
        </div>

        {{-- Minimal booking confirmation modal expected by slot-grid.js --}}
        <div id="booking-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="glass-card max-w-md w-full p-6 shadow-2xl relative border border-white/10">
                <h3 class="text-base font-bold text-white mb-3 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-question text-[#6366f1]"></i> Confirm Booking Slot
                </h3>
                <div id="booking-modal-details" class="mb-6 text-sm text-[#9ca3af] leading-relaxed"></div>
                <div class="flex justify-end gap-3 pt-4 border-t border-white/5">
                    <button id="booking-modal-cancel" class="btn-secondary-custom px-4 py-2 text-xs font-bold">Cancel</button>
                    <button id="booking-modal-confirm" class="btn-primary-custom px-4 py-2 text-xs font-bold">Confirm</button>
                </div>
            </div>
        </div>

        @if ($lot->reviewCount() > 0)
            <section class="mt-12">
                <div class="flex items-center gap-3 mb-6">
                    <h2 class="text-xl font-extrabold text-white">Recent reviews</h2>
                    <div class="flex items-center gap-1 text-sm text-[#9ca3af]">
                        <i class="fa-solid fa-star text-amber-400"></i>
                        <span class="font-bold text-white">{{ number_format((float) $lot->averageRating(), 1) }}</span>
                        <span>({{ $lot->reviewCount() }} {{ $lot->reviewCount() === 1 ? 'review' : 'reviews' }})</span>
                    </div>
                </div>

                <div class="space-y-4">
                    @foreach ($recentReviews as $review)
                        <article class="glass-card border border-white/10 p-5">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center gap-1 text-amber-400 text-xs font-bold">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <i @class(['fa-solid', 'fa-star' => $i <= $review->rating, 'fa-star-half-stroke' => false, 'fa-regular', 'fa-star' => $i > $review->rating])></i>
                                    @endfor
                                </div>
                                <span class="text-xs text-[#9ca3af]">{{ $review->created_at?->diffForHumans() }}</span>
                            </div>
                            @if ($review->comment)
                                <p class="text-sm text-[#f3f4f6] leading-relaxed mb-3">{{ $review->comment }}</p>
                            @endif
                            <p class="text-xs text-[#9ca3af] font-semibold">— {{ $review->driver?->name ?? 'Driver' }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </section>
</x-layout>