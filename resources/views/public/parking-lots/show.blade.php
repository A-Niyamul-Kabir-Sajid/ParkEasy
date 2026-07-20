<x-layout title="{{ $lot->name }}">
    @isset($isAdminPreview)
        @php
            $statusEnum = $lot->verification_status;
            $statusValue = $statusEnum instanceof \App\Enums\ParkingLotVerificationStatus ? $statusEnum : \App\Enums\ParkingLotVerificationStatus::tryFrom((int) $statusEnum);
        @endphp
        <div class="mb-6 rounded-xl border border-amber-500/40 bg-amber-500/10 p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-amber-500/20 text-amber-300">
                        <i class="fa-solid fa-shield-halved"></i>
                    </span>
                    <div>
                        <div class="text-sm font-bold text-amber-200">Admin Preview</div>
                        <div class="text-xs text-amber-100/80">
                            Status:
                            @if ($statusValue === \App\Enums\ParkingLotVerificationStatus::Verified)
                                <span class="font-bold text-emerald-300">Verified</span>
                            @elseif ($statusValue === \App\Enums\ParkingLotVerificationStatus::Rejected)
                                <span class="font-bold text-rose-300">Rejected</span>
                            @else
                                <span class="font-bold text-amber-200">Pending</span>
                            @endif
                            &middot; Public visitors will not see this lot until approved.
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.verification.index') }}" class="btn-secondary-custom px-3 py-1.5 text-xs font-bold">
                        <i class="fa-solid fa-arrow-left"></i> Back to queue
                    </a>
                    <a href="{{ route('admin.parking-lots.map', ['focus' => $lot->id]) }}" class="btn-secondary-custom px-3 py-1.5 text-xs font-bold">
                        <i class="fa-solid fa-map-location-dot text-[#6366f1]"></i> View on map
                    </a>
                    @if ($statusValue === \App\Enums\ParkingLotVerificationStatus::Pending)
                        <form method="POST" action="{{ route('admin.verification.approve', $lot) }}">
                            @csrf
                            <button type="submit" class="btn-primary-custom bg-emerald-600 hover:bg-emerald-500 px-3 py-1.5 text-xs font-bold">
                                <i class="fa-solid fa-check"></i> Approve
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.verification.reject', $lot) }}">
                            @csrf
                            <input type="hidden" name="reason" value="Rejected from admin preview." />
                            <button type="submit" class="btn-primary-custom bg-rose-600 hover:bg-rose-500 px-3 py-1.5 text-xs font-bold" onclick="return confirm('Reject this parking lot?');">
                                <i class="fa-solid fa-xmark"></i> Reject
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="mb-6">
            <a href="{{ route('parking-lots.browse') }}" class="text-sm text-[#9ca3af] hover:text-white transition duration-150 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> Back to browse
            </a>
        </div>
    @endisset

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
                        <span class="text-xs text-[#9ca3af] font-semibold">
                            <i class="fa-solid fa-circle-info"></i> Log in to book spaces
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

        <div id="slot-grid-scroll-container" 
             data-slot-endpoint="{{ route('parking-lots.slots', $lot) }}" 
             data-store-url-template="{{ route('driver.bookings.store', $lot) }}" 
             data-authenticated="{{ auth()->check() ? 'true' : 'false' }}"
             data-is-driver="{{ auth()->check() && auth()->user()->isDriver() ? 'true' : 'false' }}"
             data-login-url="{{ route('login', ['redirect' => url()->current()]) }}"
             class="overflow-x-auto overflow-y-auto mt-4 rounded-lg border border-white/10 bg-[#121824]/40">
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
                        <th class="sticky right-0 top-0 z-30 border-l border-white/10 bg-[#121824] px-4 py-3 text-center text-xs font-bold uppercase tracking-wider text-[#9ca3af]" style="width: 80px; min-width: 80px; border-bottom-width: 2px;">
                            Action
                        </th>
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
                        <tr>
                            <td class="sticky left-0 z-10 border-r border-b border-white/10 bg-[#121824] px-4 py-3 font-semibold text-white" style="width: 192px; min-width: 192px;">
                                <div>{{ $space['label'] }}</div>
                                <div class="mt-1 text-[10px] text-[#9ca3af] font-medium">
                                    Size: {{ ucfirst((string) ($spaceInfo?->size ?? 'standard')) }} · {{ $spaceInfo?->status instanceof \App\Enums\ParkingSpaceStatus ? $spaceInfo->status->label() : (\App\Enums\ParkingSpaceStatus::tryFrom((int) ($spaceInfo?->status ?? 10)) ?? \App\Enums\ParkingSpaceStatus::Open)->label() }}
                                </div>
                            </td>

                            @foreach ($space['slots'] as $slot)
                                <td @class([
                                    'border-r border-b border-white/10 px-2 py-3 text-center text-xs font-semibold tabular-nums',
                                    'bg-rose-950/40 text-rose-300' => $slot['status'] === 'booked',
                                    'bg-slate-800/60 text-slate-500' => in_array($slot['status'], ['closed', 'past'], true),
                                ]) style="@if ($slot['status'] === 'free')background-color: #275f46; color: #f1f5f9; border-bottom: 1px solid rgba(255,255,255,0.1);@endif width: 60px; min-width: 60px;">
                                    @if ($slot['status'] === 'booked')
                                        Booked
                                    @endif
                                </td>
                            @endforeach

                            <td class="sticky right-0 z-10 border-l border-b border-white/10 bg-[#121824] px-4 py-3 text-center" style="width: 80px; min-width: 80px;">
                                @auth
                                    @if (auth()->user()->isDriver())
                                        <button
                                            type="button"
                                            class="row-space-book-btn btn-primary-custom px-2.5 py-1.5 text-[10px] font-bold"
                                            data-space-index="{{ $space['space_index'] }}"
                                            data-space-label="{{ $space['label'] }}"
                                        >
                                            Book
                                        </button>
                                    @else
                                        <button
                                            type="button"
                                            class="row-space-book-btn btn-primary-custom px-2.5 py-1.5 text-[10px] font-bold opacity-80"
                                            data-non-driver="true"
                                            data-space-index="{{ $space['space_index'] }}"
                                            data-space-label="{{ $space['label'] }}"
                                        >
                                            Book
                                        </button>
                                    @endif
                                @else
                                    <a
                                        href="{{ route('login', ['redirect' => url()->current()]) }}"
                                        class="btn-primary-custom inline-block px-2.5 py-1.5 text-[10px] font-bold"
                                    >
                                        Book
                                    </a>
                                @endauth
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Interactive Booking Modal -->
        <div id="interactive-booking-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="glass-card max-w-md w-full p-6 shadow-2xl relative border border-white/10 bg-[#0b0f19]/90">
                <button id="interactive-booking-modal-close" type="button" class="absolute top-4 right-4 text-[#9ca3af] hover:text-white transition">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
                <h3 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-square-parking text-[#6366f1]"></i> Book Parking Space
                </h3>
                <form id="interactive-booking-form" method="POST" action="{{ route('driver.bookings.store', $lot) }}" class="space-y-4">
                    @csrf
                    <!-- Space Label -->
                    <div>
                        <label class="block text-xs font-bold text-[#9ca3af] uppercase mb-1">Space</label>
                        <input id="modal-space-label" type="text" readonly class="w-full rounded border border-white/10 bg-[#121824] px-3 py-2 text-sm text-[#9ca3af] focus:outline-none" />
                        <input id="modal-space-index" type="hidden" name="space_index" />
                    </div>

                    <!-- Vehicle ID -->
                    <div>
                        <label for="modal-vehicle-id" class="block text-xs font-bold text-[#9ca3af] uppercase mb-1">Vehicle ID</label>
                        <input id="modal-vehicle-id" type="text" required name="vehicle_id" value="{{ old('vehicle_id', request()->cookie('booking_vehicle_id')) }}" placeholder="e.g. DHAKA-METRO-KA-12-3456" class="w-full rounded border border-white/10 bg-[#121824] px-3 py-2 text-sm text-white focus:border-[#6366f1] focus:ring-0" />
                    </div>

                    <!-- Start & End Time -->
                    <div class="grid grid-cols-1 gap-4">
                        <div>
                            <label for="modal-start-time" class="block text-xs font-bold text-[#9ca3af] uppercase mb-1">Starting Parking Time</label>
                            <input id="modal-start-time" type="datetime-local" step="900" required name="start_time" class="w-full rounded border border-white/10 bg-[#121824] px-3 py-2 text-sm text-white focus:border-[#6366f1] focus:ring-0" />
                        </div>
                        <div>
                            <label for="modal-end-time" class="block text-xs font-bold text-[#9ca3af] uppercase mb-1">Ending Parking Time</label>
                            <input id="modal-end-time" type="datetime-local" step="900" required name="end_time" class="w-full rounded border border-white/10 bg-[#121824] px-3 py-2 text-sm text-white focus:border-[#6366f1] focus:ring-0" />
                        </div>
                    </div>

                    <!-- Dynamic Cost & Validation Message -->
                    <div id="modal-feedback-box" class="rounded-lg border p-3.5 text-xs transition duration-150 bg-white/5 border-white/10">
                        <div class="flex justify-between font-semibold text-white mb-1">
                            <span>Rate:</span>
                            <span class="text-[#06b6d4]">৳{{ number_format((float) $lot->hourly_rate, 2) }} / hr</span>
                        </div>
                        <div class="flex justify-between font-bold text-white pt-1.5 border-t border-white/5">
                            <span>Estimated Total:</span>
                            <span id="modal-estimated-total" class="text-white">৳0.00</span>
                        </div>
                        <div id="modal-error-message" class="mt-2.5 font-semibold text-rose-400 hidden flex items-start gap-1">
                            <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                            <span></span>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end gap-3 pt-3 border-t border-white/5">
                        <button id="interactive-booking-modal-cancel" type="button" class="btn-secondary-custom px-4 py-2 text-xs font-bold">Cancel</button>
                        <button id="interactive-booking-modal-submit" type="submit" class="btn-primary-custom px-5 py-2 text-xs font-bold">Confirm Booking</button>
                    </div>
                </form>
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