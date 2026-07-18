<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\ParkingSpace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('blocks guests from the per-space bookings page', function (): void {
    $lot = ParkingLot::factory()->create();
    ParkingSpace::factory()->forLot($lot)->create(['space_index' => 1]);

    $this->get(route('owner.parking-lots.spaces.bookings', [
        'parking_lot' => $lot,
        'space' => $lot->spaces()->first(),
    ]))->assertRedirect(route('login'));
});

it('blocks drivers from the per-space bookings page', function (): void {
    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ParkingSpace::factory()->forLot($lot)->create(['space_index' => 1]);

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
    $space = ParkingSpace::factory()->forLot($lot)->create(['space_index' => 1]);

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
    $ownSpace = ParkingSpace::factory()->forLot($ownLot)->create(['space_index' => 1]);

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
    $space = ParkingSpace::factory()->forLot($lot)->create([
        'space_index' => 2,
        'size' => 'compact',
    ]);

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
    $space = ParkingSpace::factory()->forLot($lot)->create(['space_index' => 1]);

    $start = Carbon::now()->addDays(2)->startOfHour()->setMinute(0)->setSecond(0);
    $end = $start->copy()->addHour();

    Booking::factory()->create([
        'parking_lot_id' => $lot->id,
        'space_index' => 1,
        'start_time' => $start->copy(),
        'end_time' => $end->copy(),
    ]);
    Booking::factory()->create([
        'parking_lot_id' => $lot->id,
        'space_index' => 2,
        'start_time' => $start->copy(),
        'end_time' => $end->copy(),
    ]);

    $this->actingAs($owner)
        ->get(route('owner.parking-lots.spaces.bookings', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertOk()
        ->assertViewHas('bookings', function ($bookings): bool {
            return $bookings->count() === 1
                && (int) $bookings->first()->space_index === 1;
        });
});

it('shows an empty state when the space has no bookings', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ParkingSpace::factory()->forLot($lot)->create(['space_index' => 1]);

    $this->actingAs($owner)
        ->get(route('owner.parking-lots.spaces.bookings', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertOk()
        ->assertSee('No bookings yet for space #1');
});

it('blocks deleting a space that has an active booking', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ParkingSpace::factory()->forLot($lot)->create(['space_index' => 1]);

    Booking::factory()->create([
        'parking_lot_id' => $lot->id,
        'space_index' => $space->space_index,
        'status' => BookingStatus::Active->value,
    ]);

    $this->actingAs($owner)
        ->delete(route('owner.parking-lots.spaces.destroy', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertRedirect(route('owner.parking-lots.show', $lot))
        ->assertSessionHas('status', "Space #{$space->space_index} has active bookings and cannot be deleted.");

    expect(ParkingSpace::query()->whereKey($space->id)->exists())->toBeTrue();
});

it('allows deleting a space whose bookings are all cancelled', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ParkingSpace::factory()->forLot($lot)->create(['space_index' => 1]);

    Booking::factory()->cancelled()->create([
        'parking_lot_id' => $lot->id,
        'space_index' => $space->space_index,
    ]);

    $this->actingAs($owner)
        ->delete(route('owner.parking-lots.spaces.destroy', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertRedirect(route('owner.parking-lots.show', $lot))
        ->assertSessionHas('status', "Space #{$space->space_index} deleted.");

    expect(ParkingSpace::query()->whereKey($space->id)->exists())->toBeFalse();
});

it('allows deleting a space whose bookings are all completed', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ParkingSpace::factory()->forLot($lot)->create(['space_index' => 1]);

    Booking::factory()->completed()->create([
        'parking_lot_id' => $lot->id,
        'space_index' => $space->space_index,
    ]);

    $this->actingAs($owner)
        ->delete(route('owner.parking-lots.spaces.destroy', [
            'parking_lot' => $lot,
            'space' => $space,
        ]))
        ->assertRedirect(route('owner.parking-lots.show', $lot))
        ->assertSessionHas('status', "Space #{$space->space_index} deleted.");

    expect(ParkingSpace::query()->whereKey($space->id)->exists())->toBeFalse();
});
