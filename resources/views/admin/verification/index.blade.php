<x-layout title="Verification queue — {{ ucfirst($statusFilter) }}">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-white/5">
        <div>
            <h1 class="text-2xl font-black text-white">
                @if ($statusFilter === 'pending')
                    <i class="fa-solid fa-hourglass-half text-amber-400 mr-2"></i>Pending Verification
                @elseif ($statusFilter === 'verified')
                    <i class="fa-solid fa-circle-check text-emerald-400 mr-2"></i>Verified Lots
                @else
                    <i class="fa-solid fa-circle-xmark text-rose-400 mr-2"></i>Rejected Lots
                @endif
            </h1>
            <p class="text-sm text-[#9ca3af] mt-1">
                @if ($statusFilter === 'pending')
                    Review parking lots submitted by owners and approve or reject them.
                @elseif ($statusFilter === 'verified')
                    Parking lots that have been approved and are publicly visible.
                @else
                    Parking lots that were rejected, including the reasons provided.
                @endif
            </p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="text-xs text-[#6366f1] hover:underline font-bold transition shrink-0">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    {{-- Status tab navigation --}}
    <div class="flex flex-wrap gap-2 mb-6">
        <a href="{{ route('admin.verification.index', ['status' => 'pending']) }}"
           class="px-4 py-2 rounded-lg text-xs font-bold transition border
                  {{ $statusFilter === 'pending' ? 'bg-amber-500/20 border-amber-500/40 text-amber-300' : 'bg-white/5 border-white/10 text-[#9ca3af] hover:text-white hover:border-white/20' }}">
            <i class="fa-solid fa-hourglass-half mr-1"></i> Pending
        </a>
        <a href="{{ route('admin.verification.index', ['status' => 'verified']) }}"
           class="px-4 py-2 rounded-lg text-xs font-bold transition border
                  {{ $statusFilter === 'verified' ? 'bg-emerald-500/20 border-emerald-500/40 text-emerald-300' : 'bg-white/5 border-white/10 text-[#9ca3af] hover:text-white hover:border-white/20' }}">
            <i class="fa-solid fa-circle-check mr-1"></i> Verified
        </a>
        <a href="{{ route('admin.verification.index', ['status' => 'rejected']) }}"
           class="px-4 py-2 rounded-lg text-xs font-bold transition border
                  {{ $statusFilter === 'rejected' ? 'bg-rose-500/20 border-rose-500/40 text-rose-300' : 'bg-white/5 border-white/10 text-[#9ca3af] hover:text-white hover:border-white/20' }}">
            <i class="fa-solid fa-circle-xmark mr-1"></i> Rejected
        </a>
    </div>

    @if ($lots->isEmpty())
        <div class="rounded-xl border border-dashed border-white/20 bg-white/5 p-10 text-center text-sm text-[#9ca3af]">
            <i class="fa-solid fa-inbox text-2xl mb-3 block text-white/20"></i>
            No {{ $statusFilter }} parking lots found.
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
                        @if ($statusFilter === 'rejected')
                            <th>Rejection Reason</th>
                        @endif
                        <th class="text-center">Preview</th>
                        @if ($statusFilter === 'pending')
                            <th class="text-center">Actions</th>
                        @else
                            <th class="text-center">Status</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lots as $row)
                        <tr>
                            <td>
                                <div class="font-bold text-white">{{ $row->name }}</div>
                                @if ($row->description)
                                    <div class="text-xs text-[#9ca3af] mt-0.5 max-w-xs truncate">{{ $row->description }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="font-semibold text-white">{{ $row->owner?->name ?? '—' }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $row->owner?->email }}</div>
                            </td>
                            <td class="text-sm font-semibold text-[#06b6d4]">৳{{ number_format((float) $row->hourly_rate, 2) }}</td>
                            <td class="text-sm text-[#9ca3af]">{{ (int) $row->available_spots }} / {{ (int) $row->total_capacity }}</td>

                            @if ($statusFilter === 'rejected')
                                <td class="text-xs text-[#9ca3af] max-w-xs">
                                    {{ $row->rejection_reason ?? '—' }}
                                </td>
                            @endif

                            <td class="text-center">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <a href="{{ route('admin.verification.preview', $row) }}" class="btn-secondary-custom px-2.5 py-1 text-[10px] font-bold whitespace-nowrap" title="Open this lot as a public visitor would see it">
                                        <i class="fa-solid fa-eye text-[#6366f1]"></i> View
                                    </a>
                                    <a href="{{ route('admin.parking-lots.map', ['focus' => $row->id]) }}" class="btn-secondary-custom px-2.5 py-1 text-[10px] font-bold whitespace-nowrap" title="Open this lot on the admin map">
                                        <i class="fa-solid fa-map-location-dot text-[#06b6d4]"></i> Map
                                    </a>
                                </div>
                            </td>

                            @if ($statusFilter === 'pending')
                                {{-- Pending: show Approve + Reject actions side by side --}}
                                <td class="text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <form method="POST" action="{{ route('admin.verification.approve', $row) }}">
                                            @csrf
                                            <button type="submit"
                                                class="btn-primary-custom bg-emerald-600 hover:bg-emerald-500 text-white font-bold px-3 py-1.5 text-xs transition duration-150 cursor-pointer border-none whitespace-nowrap">
                                                <i class="fa-solid fa-check mr-1"></i>Approve
                                            </button>
                                        </form>

                                        <details class="relative text-left">
                                            <summary class="cursor-pointer btn-primary-custom bg-rose-600 hover:bg-rose-500 text-white font-bold px-3 py-1.5 text-xs transition duration-150 border-none list-none whitespace-nowrap">
                                                <i class="fa-solid fa-xmark mr-1"></i>Reject
                                            </summary>
                                            <form method="POST" action="{{ route('admin.verification.reject', $row) }}"
                                                  class="absolute right-0 mt-2 w-72 rounded-lg border border-white/10 bg-[#121824] p-4 text-xs shadow-2xl z-50 space-y-3">
                                                @csrf
                                                <label class="block font-bold text-xs text-[#9ca3af] uppercase" for="reason-{{ $row->id }}">Rejection Reason</label>
                                                <textarea
                                                    id="reason-{{ $row->id }}"
                                                    name="reason"
                                                    rows="3"
                                                    required
                                                    minlength="5"
                                                    maxlength="1000"
                                                    class="mt-1 w-full rounded border border-white/10 bg-[#0b0f19] px-2.5 py-1.5 text-xs text-white focus:border-[#6366f1] focus:ring-0 focus:outline-none"
                                                    placeholder="Explain why this listing is being rejected...">{{ old('reason') }}</textarea>
                                                @error('reason')
                                                    <p class="mt-1 text-[#ef4444] font-semibold">{{ $message }}</p>
                                                @enderror
                                                <button type="submit"
                                                    class="w-full btn-primary-custom bg-rose-600 hover:bg-rose-500 text-white font-bold py-2 text-xs transition border-none cursor-pointer"
                                                    onclick="return confirm('Reject this parking lot?');">
                                                    Confirm rejection
                                                </button>
                                            </form>
                                        </details>
                                    </div>
                                </td>
                            @elseif ($statusFilter === 'verified')
                                <td class="text-center">
                                    <span class="badge-custom badge-success">
                                        <i class="fa-solid fa-circle-check mr-1"></i>Verified
                                    </span>
                                </td>
                            @else
                                <td class="text-center">
                                    <span class="badge-custom badge-danger">
                                        <i class="fa-solid fa-circle-xmark mr-1"></i>Rejected
                                    </span>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layout>