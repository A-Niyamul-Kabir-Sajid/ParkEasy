<x-layout title="My parking lots">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-white/5">
        <div>
            <h1 class="text-2xl font-black text-white">My Parking Lots</h1>
            <p class="text-sm text-[#9ca3af] mt-1">Manage and track verification status of all your listings.</p>
        </div>
        <a href="{{ route('owner.parking-lots.create') }}" class="btn-primary-custom px-4 py-2.5 text-xs font-bold shrink-0">
            <i class="fa-solid fa-plus"></i> Add Parking Lot
        </a>
    </div>

    @if ($lots->isEmpty())
        <div class="mt-8 rounded-xl border border-dashed border-white/20 bg-white/5 p-8 text-center text-sm text-[#9ca3af]">
            <i class="fa-solid fa-building text-2xl text-[#06b6d4] mb-2 block"></i>
            You haven't listed any parking lots yet.
        </div>
    @else
        <div class="mt-6 overflow-x-auto rounded-xl border border-white/10 bg-[#121824]/40">
            <table class="data-table-custom">
                <thead>
                    <tr>
                        <th>Lot Name</th>
                        <th>Hourly Rate</th>
                        <th>Spaces / Capacity</th>
                        <th>Verification Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lots as $row)
                        @php
                            $statusClass = match ($row->verification_status ?? null) {
                                \App\Enums\ParkingLotVerificationStatus::Verified => 'badge-success',
                                \App\Enums\ParkingLotVerificationStatus::Rejected => 'badge-danger',
                                default => 'badge-warning',
                            };
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('owner.parking-lots.show', $row) }}" class="font-bold text-white hover:text-[#6366f1] hover:underline">
                                    {{ $row->name }}
                                </a>
                            </td>
                            <td class="text-sm font-semibold text-[#06b6d4]">৳{{ number_format((float) $row->hourly_rate, 2) }}</td>
                            <td class="text-sm text-[#9ca3af]">{{ (int) $row->available_spots }} / {{ (int) $row->total_capacity }}</td>
                            <td>
                                <span class="badge-custom {{ $statusClass }}">
                                    {{ ucfirst($row->verification_status->value) }}
                                </span>
                            </td>
                            <td class="text-right text-xs">
                                <a href="{{ route('owner.parking-lots.bookings', $row) }}" class="text-[#6366f1] hover:underline font-bold transition duration-150">
                                    <i class="fa-solid fa-receipt text-xs mr-0.5"></i> Bookings
                                </a>
                                <a href="{{ route('owner.parking-lots.edit', $row) }}" class="ml-4 text-[#06b6d4] hover:underline font-bold transition duration-150">
                                    <i class="fa-solid fa-pen-to-square text-xs mr-0.5"></i> Edit
                                </a>
                                <form method="POST" action="{{ route('owner.parking-lots.destroy', $row) }}" class="inline"
                                    onsubmit="return confirm('Delete this parking lot?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ml-4 text-[#ef4444] hover:underline font-bold transition duration-150 cursor-pointer bg-transparent border-none">
                                        <i class="fa-solid fa-trash-can text-xs mr-0.5"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layout>