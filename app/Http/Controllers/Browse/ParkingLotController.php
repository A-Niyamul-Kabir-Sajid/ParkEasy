<?php

namespace App\Http\Controllers\Browse;

use App\Enums\ParkingLotVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\ParkingLot;
use App\Services\ParkingLotSlotGridService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ParkingLotController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $lots = ParkingLot::query()
            ->with('owner')
            ->where('verification_status', ParkingLotVerificationStatus::Verified->value)
            ->when($search !== '', fn ($query) => $query->whereRaw('LOWER(name) LIKE ?', ['%'.strtolower($search).'%']))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('public.parking-lots.index', [
            'lots' => $lots,
            'search' => $search,
        ]);
    }

    public function show(Request $request, ParkingLot $parking_lot, ParkingLotSlotGridService $service): View
    {
        abort_unless(
            $parking_lot->verification_status === ParkingLotVerificationStatus::Verified,
            404
        );

        $parking_lot->load([
            'owner',
            'spaces' => fn ($query) => $query->orderBy('space_index'),
        ]);

        $user = $request->user();
        $slotGrid = null;
        $selectedDate = Carbon::today()->toDateString();

        if ($user !== null && method_exists($user, 'isDriver') && $user->isDriver()) {
            $requestedDate = (string) $request->query('date', $selectedDate);
            $parsedDate = Carbon::createFromFormat('Y-m-d', $requestedDate);

            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $requestedDate) {
                $requestedDate = $selectedDate;
            }

            $selectedDate = $requestedDate;
            $slotGrid = $service->buildForDate($parking_lot, Carbon::createFromFormat('Y-m-d', $selectedDate));
        }

        return view('public.parking-lots.show', [
            'lot' => $parking_lot,
            'spaces' => $parking_lot->spaces,
            'slotGrid' => $slotGrid,
            'selectedDate' => $selectedDate,
        ]);
    }
}
