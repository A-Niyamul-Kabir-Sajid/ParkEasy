<?php

declare(strict_types=1);

use App\Models\ParkingLot;
use App\Models\ParkingLotHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('blocks guests and drivers from creating hours overrides', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();

    $this->post(route('owner.parking-lots.hours.store', $lot), [
        'date' => Carbon::tomorrow()->toDateString(),
        'open_time' => '10:00',
        'close_time' => '14:00',
    ])->assertRedirect(route('login'));

    $this->actingAs(User::factory()->asDriver()->create())
        ->post(route('owner.parking-lots.hours.store', $lot), [
            'date' => Carbon::tomorrow()->toDateString(),
            'open_time' => '10:00',
            'close_time' => '14:00',
        ])
        ->assertForbidden();

    expect(ParkingLotHour::count())->toBe(0);
});

it('blocks an owner from editing another owner\'s lot', function (): void {
    $owner = User::factory()->asOwner()->create();
    $other = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();

    $this->actingAs($other)
        ->post(route('owner.parking-lots.hours.store', $lot), [
            'date' => Carbon::tomorrow()->toDateString(),
            'open_time' => '10:00',
            'close_time' => '14:00',
        ])
        ->assertForbidden();

    expect(ParkingLotHour::count())->toBe(0);
});

it('creates a new hours override for the lot', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();
    $date = Carbon::tomorrow()->toDateString();

    $this->actingAs($owner)
        ->from(route('owner.parking-lots.edit', $lot))
        ->post(route('owner.parking-lots.hours.store', $lot), [
            'date' => $date,
            'open_time' => '10:00',
            'close_time' => '14:00',
        ])
        ->assertRedirect(route('owner.parking-lots.edit', $lot))
        ->assertSessionHas('status');

    // Query through Eloquent and compare the model values directly.
    $row = ParkingLotHour::query()
        ->where('parking_lot_id', $lot->id)
        ->whereDate('date', $date)
        ->first();

    expect($row)->not->toBeNull()
        ->and($row->effectiveOpenTime())->toBe('10:00:00')
        ->and($row->effectiveCloseTime())->toBe('14:00:00')
        ->and($row->is_closed)->toBeFalse();
});

it('updates an existing override on the same date', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();
    $date = Carbon::tomorrow()->toDateString();

    ParkingLotHour::factory()->for($lot)->create([
        'date' => $date,
        'open_time' => '08:00:00',
        'close_time' => '20:00:00',
    ]);

    $this->actingAs($owner)
        ->post(route('owner.parking-lots.hours.store', $lot), [
            'date' => $date,
            'open_time' => '09:30',
            'close_time' => '13:00',
        ])
        ->assertRedirect();

    expect(ParkingLotHour::where('parking_lot_id', $lot->id)->whereDate('date', $date)->count())->toBe(1);

    $row = ParkingLotHour::query()
        ->where('parking_lot_id', $lot->id)
        ->whereDate('date', $date)
        ->first();

    expect($row)->not->toBeNull()
        ->and($row->effectiveOpenTime())->toBe('09:30:00')
        ->and($row->effectiveCloseTime())->toBe('13:00:00');
});

it('creates a closed override when is_closed is flagged', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();
    $date = Carbon::tomorrow()->toDateString();

    $this->actingAs($owner)
        ->post(route('owner.parking-lots.hours.store', $lot), [
            'date' => $date,
            'is_closed' => true,
        ])
        ->assertRedirect();

    $row = ParkingLotHour::query()
        ->where('parking_lot_id', $lot->id)
        ->whereDate('date', $date)
        ->first();

    expect($row)->not->toBeNull()
        ->and($row->is_closed)->toBeTrue()
        ->and($row->open_time)->toBeNull()
        ->and($row->close_time)->toBeNull();
});

it('requires open and close times when not closed', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();

    $this->actingAs($owner)
        ->from(route('owner.parking-lots.edit', $lot))
        ->post(route('owner.parking-lots.hours.store', $lot), [
            'date' => Carbon::tomorrow()->toDateString(),
            'open_time' => '10:00',
        ])
        ->assertRedirect(route('owner.parking-lots.edit', $lot))
        ->assertSessionHasErrors(['open_time']);

    expect(ParkingLotHour::count())->toBe(0);
});

it('rejects past dates', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();

    $this->actingAs($owner)
        ->post(route('owner.parking-lots.hours.store', $lot), [
            'date' => Carbon::yesterday()->toDateString(),
            'open_time' => '10:00',
            'close_time' => '14:00',
        ])
        ->assertSessionHasErrors(['date']);

    expect(ParkingLotHour::count())->toBe(0);
});

it('rejects malformed times', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();

    $this->actingAs($owner)
        ->post(route('owner.parking-lots.hours.store', $lot), [
            'date' => Carbon::tomorrow()->toDateString(),
            'open_time' => '25:99',
            'close_time' => 'ten',
        ])
        ->assertSessionHasErrors(['open_time', 'close_time']);

    expect(ParkingLotHour::count())->toBe(0);
});

it('deletes an override when the owner removes it', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();
    $override = ParkingLotHour::factory()->for($lot)->create();

    $this->actingAs($owner)
        ->from(route('owner.parking-lots.edit', $lot))
        ->delete(route('owner.parking-lots.hours.destroy', [$lot, $override->id]))
        ->assertRedirect(route('owner.parking-lots.edit', $lot))
        ->assertSessionHas('status');

    expect(ParkingLotHour::find($override->id))->toBeNull();
});

it('blocks the destroy action for non-owners', function (): void {
    $owner = User::factory()->asOwner()->create();
    $other = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();
    $override = ParkingLotHour::factory()->for($lot)->create();

    $this->actingAs($other)
        ->delete(route('owner.parking-lots.hours.destroy', [$lot, $override->id]))
        ->assertForbidden();

    expect(ParkingLotHour::find($override->id))->not->toBeNull();
});

it('returns 404 when destroying an override that does not belong to the lot', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();
    $other = ParkingLot::factory()->verified()->create();
    $override = ParkingLotHour::factory()->for($other)->create();

    $this->actingAs($owner)
        ->delete(route('owner.parking-lots.hours.destroy', [$lot, $override->id]))
        ->assertNotFound();

    expect(ParkingLotHour::find($override->id))->not->toBeNull();
});
