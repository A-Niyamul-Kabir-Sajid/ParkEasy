<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ParkingLotVerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectParkingLotRequest;
use App\Models\ParkingLot;
use App\Models\VerificationRequest;
use App\Notifications\ParkingLotRejectedNotification;
use App\Services\ParkingLotSlotGridService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ParkingLotVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->query('status', 'pending');

        $statusEnum = match ($statusFilter) {
            'verified' => ParkingLotVerificationStatus::Verified,
            'rejected' => ParkingLotVerificationStatus::Rejected,
            default => ParkingLotVerificationStatus::Pending,
        };

        $lots = ParkingLot::query()
            ->with('owner')
            ->where('verification_status', $statusEnum->value)
            ->latest()
            ->get();

        return view('admin.verification.index', [
            'lots' => $lots,
            'statusFilter' => $statusFilter,
            'statusEnum' => $statusEnum,
        ]);
    }

    public function preview(Request $request, ParkingLot $parking_lot, ParkingLotSlotGridService $service): View
    {
        $this->authorize('verify', $parking_lot);

        $parking_lot->load([
            'owner',
            'spaces' => fn ($query) => $query->orderBy('space_number'),
            'reviews' => fn ($query) => $query->latest()->limit(10)->with('driver'),
        ]);

        $requestedDate = (string) $request->query('date', Carbon::today()->toDateString());
        $parsedDate = Carbon::createFromFormat('Y-m-d', $requestedDate);
        $selectedDate = ($parsedDate !== false && $parsedDate->format('Y-m-d') === $requestedDate)
            ? $requestedDate
            : Carbon::today()->toDateString();

        $slotGrid = $service->buildForDate($parking_lot, Carbon::createFromFormat('Y-m-d', $selectedDate));

        return view('public.parking-lots.show', [
            'lot' => $parking_lot,
            'spaces' => $parking_lot->spaces,
            'slotGrid' => $slotGrid,
            'selectedDate' => $selectedDate,
            'recentReviews' => $parking_lot->reviews,
            'isAdminPreview' => true,
        ]);
    }

    public function map(): View
    {
        return view('admin.parking-lots.map');
    }

    public function approve(Request $request, ParkingLot $parking_lot): RedirectResponse
    {
        $this->authorize('verify', $parking_lot);

        if ($parking_lot->verification_status !== ParkingLotVerificationStatus::Pending) {
            return redirect()
                ->route('admin.verification.index')
                ->with('status', 'Only pending lots can be approved.');
        }

        $parking_lot->update([
            'verification_status' => ParkingLotVerificationStatus::Verified,
        ]);

        VerificationRequest::create([
            'lot_id' => $parking_lot->lot_id,
            'status' => 'approved',
            'requested_by' => $parking_lot->owner_id,
        ]);

        return redirect()
            ->route('admin.verification.index')
            ->with('status', 'Parking lot approved.');
    }

    public function reject(RejectParkingLotRequest $request, ParkingLot $parking_lot): RedirectResponse
    {
        $this->authorize('verify', $parking_lot);

        if ($parking_lot->verification_status !== ParkingLotVerificationStatus::Pending) {
            return redirect()
                ->route('admin.verification.index')
                ->with('status', 'Only pending lots can be rejected.');
        }

        $reason = $request->validated()['reason'];

        $parking_lot->update([
            'verification_status' => ParkingLotVerificationStatus::Rejected,
        ]);

        VerificationRequest::create([
            'lot_id' => $parking_lot->lot_id,
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'requested_by' => $parking_lot->owner_id,
        ]);

        if ($parking_lot->owner !== null) {
            $parking_lot->owner->notify(new ParkingLotRejectedNotification($parking_lot, $reason));
        }

        return redirect()
            ->route('admin.verification.index')
            ->with('status', 'Parking lot rejected.');
    }
}
