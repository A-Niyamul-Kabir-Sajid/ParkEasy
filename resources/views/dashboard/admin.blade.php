<x-layout title="Admin dashboard">
    @php
        $pendingCount = App\Models\ParkingLot::query()
            ->where('verification_status', App\Enums\ParkingLotVerificationStatus::Pending->value)
            ->count();
        $verifiedCount = App\Models\ParkingLot::query()
            ->where('verification_status', App\Enums\ParkingLotVerificationStatus::Verified->value)
            ->count();
        $rejectedCount = App\Models\ParkingLot::query()
            ->where('verification_status', App\Enums\ParkingLotVerificationStatus::Rejected->value)
            ->count();
    @endphp

    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-white/5">
        <div>
            <h1 class="text-2xl font-black text-white">Administrator Portal</h1>
            <p class="text-sm text-[#9ca3af] mt-1">
                Welcome back, {{ auth()->user()->name }}. Review submitted parking lots and monitor system actions.
            </p>
        </div>
        <a href="{{ route('admin.verification.index') }}"
            class="btn-primary-custom px-4 py-2.5 text-xs font-bold shrink-0">
            <i class="fa-solid fa-list-check"></i> Open verification queue
        </a>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <!-- Stat: Pending -->
        <a href="{{ route('admin.verification.index', ['status' => 'pending']) }}" class="glass-card metric-card hover:border-amber-500/40 hover:bg-amber-500/5 transition cursor-pointer group">
            <div class="metric-icon-box bg-amber-500/10 text-amber-400 border-amber-500/20 group-hover:scale-110 transition duration-200">
                <i class="fa-solid fa-hourglass-half text-xl"></i>
            </div>
            <div class="metric-info">
                <h3 class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Pending Verification</h3>
                <span class="value text-2xl font-black text-white">{{ $pendingCount }}</span>
                <p class="text-[10px] text-amber-400 font-bold mt-1">Review pending queue &rarr;</p>
            </div>
        </a>

        <!-- Stat: Verified -->
        <a href="{{ route('admin.verification.index', ['status' => 'verified']) }}" class="glass-card metric-card hover:border-emerald-500/40 hover:bg-emerald-500/5 transition cursor-pointer group">
            <div class="metric-icon-box bg-emerald-500/10 text-emerald-400 border-emerald-500/20 group-hover:scale-110 transition duration-200">
                <i class="fa-solid fa-circle-check text-xl"></i>
            </div>
            <div class="metric-info">
                <h3 class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Verified Lots</h3>
                <span class="value text-2xl font-black text-white">{{ $verifiedCount }}</span>
                <p class="text-[10px] text-emerald-400 font-bold mt-1">View verified list &rarr;</p>
            </div>
        </a>

        <!-- Stat: Rejected -->
        <a href="{{ route('admin.verification.index', ['status' => 'rejected']) }}" class="glass-card metric-card hover:border-rose-500/40 hover:bg-rose-500/5 transition cursor-pointer group">
            <div class="metric-icon-box bg-rose-500/10 text-rose-400 border-rose-500/20 group-hover:scale-110 transition duration-200">
                <i class="fa-solid fa-circle-xmark text-xl"></i>
            </div>
            <div class="metric-info">
                <h3 class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Rejected Lots</h3>
                <span class="value text-2xl font-black text-white">{{ $rejectedCount }}</span>
                <p class="text-[10px] text-rose-400 font-bold mt-1">View rejected list &rarr;</p>
            </div>
        </a>
    </div>
</x-layout>