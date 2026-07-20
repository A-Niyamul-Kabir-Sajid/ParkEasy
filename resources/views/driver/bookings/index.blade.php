<x-layout title="My bookings">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-white/5">
        <div>
            <h1 class="text-2xl font-black text-white">My Reservations</h1>
            <p class="mt-1 text-sm text-[#9ca3af]">
                All your parking space bookings and logs.
            </p>
        </div>
        
    </div>

    <div
        data-map-container
        data-map-endpoint="{{ route('parking-lots.map-data') }}"
        data-csrf="{{ csrf_token() }}"
        class="mt-4 mb-6 hidden w-full overflow-hidden rounded-xl border border-white/10 bg-[#121824]/50" style="height: 420px;"
    ></div>

    <div
        data-map-empty
        class="mt-4 mb-6 hidden w-full rounded-xl border border-dashed border-white/20 bg-white/5 px-4 py-8 text-center text-sm text-[#9ca3af]"
    >
        <i class="fa-solid fa-triangle-exclamation mb-2 text-lg text-amber-500 block"></i>
        No verified parking lots are available yet.
    </div>

    <div class="hidden">
        <x-parking-map-toggle />
    </div>

    @if ($bookings->isEmpty())
        <div class="mt-8 rounded-xl border border-dashed border-white/20 bg-white/5 p-8 text-center text-sm text-[#9ca3af]">
            <i class="fa-solid fa-receipt text-2xl text-[#06b6d4] mb-2 block"></i>
            You have no bookings yet. <a href="{{ route('parking-lots.browse') }}" class="text-[#6366f1] hover:underline font-semibold">Find a parking lot</a> to get started.
        </div>
    @else
        <div class="mt-6 overflow-x-auto rounded-xl border border-white/10 bg-[#121824]/40">
            <table class="data-table-custom">
                <thead>
                    <tr>
                        <th>Parking lot</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bookings as $booking)
                        @php
                            $statusClass = match ($booking->status) {
                                App\Enums\BookingStatus::Active => 'badge-success',
                                App\Enums\BookingStatus::Cancelled => 'badge-danger',
                                App\Enums\BookingStatus::Completed => 'badge-info',
                                default => 'badge-warning',
                            };
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('parking-lots.show', $booking->parkingLot) }}" class="font-bold text-white hover:text-[#6366f1] hover:underline">
                                    {{ $booking->parkingLot?->name ?? 'Lot removed' }}
                                </a>
                            </td>
                            <td class="text-xs text-[#9ca3af]">{{ $booking->start_time->format('M j, Y g:i A') }}</td>
                            <td class="text-xs text-[#9ca3af]">{{ $booking->end_time->format('M j, Y g:i A') }}</td>
                            <td>
                                <span class="badge-custom {{ $statusClass }}">
                                    {{ ucfirst($booking->status->name) }}
                                </span>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <a href="{{ route('driver.bookings.show', $booking) }}" class="btn-secondary-custom px-3 py-1.5 text-xs font-bold">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>

                                    @if ($booking->isReviewable())
                                        <a href="{{ route('driver.reviews.create', $booking->parkingLot) }}" class="btn-secondary-custom px-3 py-1.5 text-xs font-bold">
                                            <i class="fa-solid fa-star"></i> Review
                                        </a>
                                    @else
                                        <button
                                            type="button"
                                            disabled
                                            aria-disabled="true"
                                            title="You can only review completed bookings you haven't reviewed yet."
                                            class="btn-secondary-custom px-3 py-1.5 text-xs font-bold opacity-50 cursor-not-allowed"
                                        >
                                            <i class="fa-solid fa-star"></i> Review
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6" id="bookings-pagination">
            {{ $bookings->links() }}
        </div>

        <script>
            (function () {
                const container = document.querySelector('div.overflow-x-auto');
                const tbody = container.querySelector('tbody');
                const pager = document.getElementById('bookings-pagination');

                async function loadPage(url) {
                    try {
                        const res = await fetch(url, { headers: { Accept: 'application/json' } });
                        if (!res.ok) throw new Error('Failed');
                        const json = await res.json();
                        tbody.innerHTML = '';
                        (json.data || []).forEach(b => {
                            const tr = document.createElement('tr');
                            
                            let statusBadgeClass = 'badge-warning';
                            if (b.status.toLowerCase() === 'active') statusBadgeClass = 'badge-success';
                            if (b.status.toLowerCase() === 'cancelled') statusBadgeClass = 'badge-danger';
                            if (b.status.toLowerCase() === 'completed') statusBadgeClass = 'badge-info';

                            tr.innerHTML = `
                                <td><a href="${b.lot_url || '#'}" class="font-bold text-white hover:text-[#6366f1] hover:underline">${b.lot_name}</a></td>
                                <td class="text-xs text-[#9ca3af]">${new Date(b.start).toLocaleString()}</td>
                                <td class="text-xs text-[#9ca3af]">${new Date(b.end).toLocaleString()}</td>
                                <td><span class="badge-custom ${statusBadgeClass}">${b.status}</span></td>
                                <td class="text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="${b.show_url}" class="btn-secondary-custom px-3 py-1.5 text-xs font-bold"><i class="fa-solid fa-eye"></i> View</a>
                                        ${b.can_review
                                            ? `<a href="${b.review_url}" class="btn-secondary-custom px-3 py-1.5 text-xs font-bold"><i class="fa-solid fa-star"></i> Review</a>`
                                            : `<button type="button" disabled class="btn-secondary-custom px-3 py-1.5 text-xs font-bold opacity-50 cursor-not-allowed"><i class="fa-solid fa-star"></i> Review</button>`
                                        }
                                    </div>
                                </td>
                            `;
                            tbody.appendChild(tr);
                        });

                        // update pager links to point to JSON endpoints
                        if (pager) {
                            const links = pager.querySelectorAll('a');
                            links.forEach(a => {
                                a.addEventListener('click', (ev) => {
                                    ev.preventDefault();
                                    loadPage(a.href);
                                });
                            });
                        }
                    } catch (e) { console.error(e); alert('Unable to load bookings'); }
                }

                // hijack initial pager links
                if (pager) {
                    pager.querySelectorAll('a').forEach(a => a.addEventListener('click', (ev) => { ev.preventDefault(); loadPage(a.href); }));
                }
            })();
        </script>
    @endif
</x-layout>