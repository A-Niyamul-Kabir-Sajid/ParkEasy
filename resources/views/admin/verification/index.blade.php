<x-layout title="Verification queue">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-white/5">
        <div>
            <h1 class="text-2xl font-black text-white">Verification Queue</h1>
            <p class="text-sm text-[#9ca3af] mt-1">
                Review parking lots submitted by owners and approve or reject them.
            </p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="text-xs text-[#6366f1] hover:underline font-bold transition">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    @if ($pending->isEmpty())
        <div class="rounded-xl border border-dashed border-white/20 bg-white/5 p-8 text-center text-sm text-[#9ca3af]">
            No parking lots are waiting for verification right now.
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-white/10 bg-[#121824]/40">
            <table class="data-table-custom">
                <thead>
                    <tr>
                        <th>Lot</th>
                        <th>Owner</th>
                        <th>Rate</th>
                        <th>Capacity</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pending as $row)
                        <tr>
                            <td>
                                <div class="font-bold text-white">{{ $row->name }}</div>
                                @if ($row->description)
                                    <div class="text-xs text-[#9ca3af] mt-0.5">{{ $row->description }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="font-semibold text-white">{{ $row->owner?->name ?? '—' }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $row->owner?->email }}</div>
                            </td>
                            <td class="text-sm font-semibold text-[#06b6d4]">৳{{ number_format((float) $row->hourly_rate, 2) }}</td>
                            <td class="text-sm text-[#9ca3af]">{{ (int) $row->available_spots }} / {{ (int) $row->total_capacity }}</td>
                            <td class="text-right text-xs">
                                <form method="POST" action="{{ route('admin.verification.approve', $row) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-primary-custom bg-emerald-600 hover:bg-emerald-500 text-white font-bold px-3 py-1.5 text-xs transition duration-150 cursor-pointer border-none">
                                        Approve
                                    </button>
                                </form>
                                <details class="ml-2 inline-block text-left relative">
                                    <summary class="inline-block cursor-pointer btn-primary-custom bg-rose-600 hover:bg-rose-500 text-white font-bold px-3 py-1.5 text-xs transition duration-150 border-none list-none">Reject</summary>
                                    <form method="POST" action="{{ route('admin.verification.reject', $row) }}" class="absolute right-0 mt-2 w-72 rounded-lg border border-white/10 bg-[#121824] p-4 text-xs shadow-2xl z-50 space-y-3">
                                        @csrf
                                        <label class="block font-bold text-xs text-[#9ca3af] uppercase" for="reason-{{ $row->id }}">Rejection Reason</label>
                                        <textarea id="reason-{{ $row->id }}" name="reason" rows="3" required minlength="5" maxlength="1000" class="mt-1 w-full rounded border border-white/10 bg-[#0b0f19] px-2.5 py-1.5 text-xs text-white focus:border-[#6366f1] focus:ring-0 focus:outline-none" placeholder="Explain why this listing is being rejected...">{{ old('reason') }}</textarea>
                                        @error('reason')
                                            <p class="mt-1 text-[#ef4444] font-semibold">{{ $message }}</p>
                                        @enderror
                                        <button type="submit" class="w-full btn-primary-custom bg-rose-600 hover:bg-rose-500 text-white font-bold py-2 text-xs transition border-none cursor-pointer" onclick="return confirm('Reject this parking lot?');">
                                            Confirm rejection
                                        </button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($recent->isNotEmpty())
        <h2 class="mt-12 mb-4 text-base font-bold text-white flex items-center gap-1.5">
            <i class="fa-solid fa-clock-rotate-left text-[#6366f1]"></i> Recent Decisions
        </h2>
        <div class="overflow-x-auto rounded-xl border border-white/10 bg-[#121824]/40">
            <table class="data-table-custom">
                <thead>
                    <tr>
                        <th>Lot</th>
                        <th>Owner</th>
                        <th>Status</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recent as $row)
                        @php
                            $statusClass = match ($row->verification_status->value) {
                                'verified' => 'badge-success',
                                'rejected' => 'badge-danger',
                                default    => 'badge-warning',
                            };
                        @endphp
                        <tr>
                            <td class="font-bold text-white">{{ $row->name }}</td>
                            <td class="text-white">{{ $row->owner?->name ?? '—' }}</td>
                            <td>
                                <span class="badge-custom {{ $statusClass }}">
                                    {{ ucfirst($row->verification_status->value) }}
                                </span>
                            </td>
                            <td class="text-xs text-[#9ca3af]">
                                {{ $row->rejection_reason ?? '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layout>