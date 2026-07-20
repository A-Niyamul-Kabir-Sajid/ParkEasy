<x-layout title="Owner dashboard">
    @php
        $owner = auth()->user();
        $lots = $owner->parkingLots()->latest()->get();
        $revenue = $revenue ?? [
            'lifetime' => 0.0,
            'this_month' => 0.0,
            'paid_bookings' => 0,
            'completed_bookings' => 0,
            'upcoming_bookings' => 0,
        ];
    @endphp

    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-white/5">
        <div>
            <h1 class="text-2xl font-black text-white">Owner Dashboard</h1>
            <p class="text-sm text-[#9ca3af] mt-1">
                Welcome back, {{ $owner->name }}. Manage your parking spaces, check live bookings, and review revenue reports.
            </p>
        </div>
        <a href="{{ route('owner.parking-lots.create') }}"
            class="btn-primary-custom px-4 py-2.5 text-xs font-bold shrink-0">
            <i class="fa-solid fa-plus"></i> Add Parking Lot
        </a>
    </div>

    <!-- Metrics Grid -->
    <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Metric 1: Lifetime revenue -->
        <a href="{{ route('owner.parking-lots.index') }}" class="glass-card metric-card hover:border-emerald-500/40 hover:bg-emerald-500/5 transition cursor-pointer group">
            <div class="metric-icon-box bg-emerald-500/10 text-emerald-400 border-emerald-500/20 group-hover:scale-110 transition duration-200">
                <i class="fa-solid fa-sack-dollar text-xl"></i>
            </div>
            <div class="metric-info">
                <h3 class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Lifetime Revenue</h3>
                <span class="value text-lg font-black text-white">&#2547;{{ number_format((float) $revenue['lifetime'], 2) }}</span>
                <p class="text-[10px] text-emerald-400 font-bold mt-1">
                    From {{ (int) $revenue['paid_bookings'] }} paid {{ \Illuminate\Support\Str::plural('booking', (int) $revenue['paid_bookings']) }}.
                </p>
            </div>
        </a>

        <!-- Metric 2: This month revenue -->
        <a href="{{ route('owner.parking-lots.index') }}" class="glass-card metric-card hover:border-[#06b6d4]/40 hover:bg-[#06b6d4]/5 transition cursor-pointer group">
            <div class="metric-icon-box bg-[#06b6d4]/10 text-[#06b6d4] border-[#06b6d4]/20 group-hover:scale-110 transition duration-200">
                <i class="fa-solid fa-chart-line text-xl"></i>
            </div>
            <div class="metric-info">
                <h3 class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">This Month</h3>
                <span class="value text-lg font-black text-white">&#2547;{{ number_format((float) $revenue['this_month'], 2) }}</span>
            </div>
        </a>

        <!-- Metric 3: Upcoming bookings -->
        <a href="{{ route('owner.parking-lots.index') }}" class="glass-card metric-card hover:border-amber-500/40 hover:bg-amber-500/5 transition cursor-pointer group">
            <div class="metric-icon-box bg-amber-500/10 text-amber-400 border-amber-500/20 group-hover:scale-110 transition duration-200">
                <i class="fa-solid fa-calendar-days text-xl"></i>
            </div>
            <div class="metric-info">
                <h3 class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Upcoming</h3>
                <span class="value text-lg font-black text-white">{{ (int) $revenue['upcoming_bookings'] }}</span>
                <p class="text-[10px] text-[#9ca3af] font-medium mt-1">
                    Active & pending reservations
                </p>
            </div>
        </a>

        <!-- Metric 4: Total lots -->
        <a href="{{ route('owner.parking-lots.index') }}" class="glass-card metric-card hover:border-[#6366f1]/40 hover:bg-[#6366f1]/5 transition cursor-pointer group">
            <div class="metric-icon-box bg-[#6366f1]/10 text-[#6366f1] border-[#6366f1]/20 group-hover:scale-110 transition duration-200">
                <i class="fa-solid fa-building text-xl"></i>
            </div>
            <div class="metric-info">
                <h3 class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Total Lots</h3>
                <span class="value text-lg font-black text-white">{{ $lots->count() }}</span>
            </div>
        </a>
    </div>

    <div class="mb-6 flex items-center justify-between">
        <h2 class="text-base font-bold text-white flex items-center gap-1.5">
            <i class="fa-solid fa-list-check text-[#6366f1]"></i> Recent Parking Lots
        </h2>
        <a href="{{ route('owner.parking-lots.index') }}" class="text-xs text-[#6366f1] hover:underline font-bold transition duration-150">
            View All Lots ({{ $lots->count() }}) <i class="fa-solid fa-chevron-right text-[9px] ml-0.5"></i>
        </a>
    </div>

    @if ($lots->isEmpty())
        <div class="rounded-xl border border-dashed border-white/20 bg-white/5 p-8 text-center text-sm text-[#9ca3af]">
            <i class="fa-solid fa-circle-question text-2xl text-[#06b6d4] mb-2 block"></i>
            You haven't listed any parking lots yet. Click <span class="font-bold text-white">+ New parking lot</span> to get started.
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-white/10 bg-[#121824]/40">
            <table class="data-table-custom">
                <thead>
                    <tr>
                        <th>Lot Name</th>
                        <th>Rate</th>
                        <th>Spaces / Capacity</th>
                        <th>Verification Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lots->take(5) as $row)
                        @php
                            $statusClass = match ($row->verification_status ?? null) {
                                \App\Enums\ParkingLotVerificationStatus::Verified => 'badge-success',
                                \App\Enums\ParkingLotVerificationStatus::Rejected => 'badge-danger',
                                default => 'badge-warning',
                            };
                        @endphp
                        <tr>
                            <td><a href="{{ route('owner.parking-lots.show', $row) }}" class="font-medium underline">{{ $row->name }}</a></td>
                            <td class="text-sm font-semibold text-[#06b6d4]">&#2547;{{ number_format((float) $row->hourly_rate, 2) }}</td>
                            <td class="text-sm text-[#9ca3af]">{{ (int) $row->available_spots }} / {{ (int) $row->total_capacity }}</td>
                            <td>
                                <span class="badge-custom {{ $statusClass }}">
                                    {{ ucfirst($row->verification_status->value) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layout>