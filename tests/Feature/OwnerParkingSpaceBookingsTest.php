<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\ParkingSpace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

function ownerSpaceBookingSpace(ParkingLot $lot, int $index = 1): ParkingSpace
{
    return $lot->spaces()->where('space_number', $index)->firstOrFail();
}

it('blocks guests from the per-space bookings page', function (): void {
    $lot = ParkingLot::factory()->create();
    $space = ownerSpaceBookingSpace($lot);

    $this->get(route('owner.parking-lots.spaces.bookings', [
        'parking_lot' => $lot,
        'space' => $space,
    ]))->assertRedirect(route('login'));
});

it('blocks drivers from the per-space bookings page', function (): void {
    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ownerSpaceBookingSpace($lot);

    $this->actingAs($driver)
        ->get(route('owner.parking-lots.spaces.bookings', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertForbidden();
});

it('blocks another owner from viewing a space on a lot they do not own', function (): void {
    $owner = User::factory()->asOwner()->create();
    $otherOwner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($otherOwner)->create();
    $space = ownerSpaceBookingSpace($lot);

    $this->actingAs($owner)
        ->get(route('owner.parking-lots.spaces.bookings', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertForbidden();
});

it('returns 403 when the space belongs to a different lot the owner does not own', function (): void {
    $owner = User::factory()->asOwner()->create();
    $ownLot = ParkingLot::factory()->forOwner($owner)->create();
    $otherLot = ParkingLot::factory()->create();
    $ownSpace = ownerSpaceBookingSpace($ownLot);

    $this->actingAs($owner)
        ->get(route('owner.parking-lots.spaces.bookings', [
            'parking_lot' => $otherLot,
            'space' => $ownSpace,
        ]))
        ->assertForbidden();
});

it('returns 404 when the space id does not exist', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();

    $this->actingAs($owner)
        ->get(route('owner.parking-lots.spaces.bookings', [
            'parking_lot' => $lot,
            'space' => 99999,
        ]))
        ->assertNotFound();
});

it('renders the per-space bookings page for the owner', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create([
        'name' => 'KUET Lot',
    ]);
    $space = ownerSpaceBookingSpace($lot, 2);

    $this->actingAs($owner)
        ->get(route('owner.parking-lots.spaces.bookings', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertOk()
        ->assertViewIs('owner.parking-lots.spaces.bookings')
        ->assertViewHas('parkingLot', $lot)
        ->assertViewHas('space', $space)
        ->assertSee('Space #2')
        ->assertSee('KUET Lot');
});

it('only lists bookings for the requested space_index', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space1 = ownerSpaceBookingSpace($lot, 1);
    $space2 = ownerSpaceBookingSpace($lot, 2);

    $start = Carbon::now()->addDays(2)->startOfHour()->setMinute(0)->setSecond(0);
    $end = $start->copy()->addHour();

    Booking::factory()->create([
        'space_id' => $space1->space_id,
        'booking_date' => $start->toDateString(),
        'start_time' => $start->copy(),
        'end_time' => $end->copy(),
        'total_fee' => 50.00,
    ]);
    Booking::factory()->create([
        'space_id' => $space2->space_id,
        'booking_date' => $start->toDateString(),
        'start_time' => $start->copy(),
        'end_time' => $end->copy(),
        'total_fee' => 50.00,
    ]);

    $this->actingAs($owner)
        ->get(route('owner.parking-lots.spaces.bookings', [
            'parking_lot' => $lot,
            'space' => $space1,
        ]))
        ->assertOk()
        ->assertViewHas('bookings', function ($bookings): bool {
            return $bookings->count() === 1
                && (int) $bookings->first()->space->space_number === 1;
        });
});

it('shows an empty state when the space has no bookings', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ownerSpaceBookingSpace($lot);

    $this->actingAs($owner)
        ->get(route('owner.parking-lots.spaces.bookings', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertOk()
        ->assertSee('No bookings logged yet for space #1');
});

it('blocks deleting a space that has an active booking', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ownerSpaceBookingSpace($lot);

    Booking::factory()->create([
        'space_id' => $space->space_id,
        'status' => BookingStatus::Active->value,
    ]);

    $this->actingAs($owner)
        ->delete(route('owner.parking-lots.spaces.destroy', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertRedirect(route('owner.parking-lots.show', $lot))
        ->assertSessionHas('status', "Space #{$space->space_number} has active bookings and cannot be deleted.");
    expect(ParkingSpace::query()->whereKey($space->space_id)->exists())->toBeTrue();
});

it('allows deleting a space whose bookings are all cancelled', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ownerSpaceBookingSpace($lot);

    Booking::factory()->cancelled()->create([
        'space_id' => $space->space_id,
    ]);

    $this->actingAs($owner)
        ->delete(route('owner.parking-lots.spaces.destroy', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertRedirect(route('owner.parking-lots.show', $lot))
        ->assertSessionHas('status', "Space #{$space->space_number} deleted.");

    expect(ParkingSpace::query()->whereKey($space->space_id)->exists())->toBeFalse();
});

it('allows deleting a space whose bookings are all completed', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ownerSpaceBookingSpace($lot);

    Booking::factory()->completed()->create([
        'space_id' => $space->space_id,
    ]);

    $this->actingAs($owner)
        ->delete(route('owner.parking-lots.spaces.destroy', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertRedirect(route('owner.parking-lots.show', $lot))
        ->assertSessionHas('status', "Space #{$space->space_number} deleted.");

    expect(ParkingSpace::query()->whereKey($space->space_id)->exists())->toBeFalse();
});
