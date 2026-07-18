<?php

use App\Enums\ParkingSpaceStatus;
use App\Models\ParkingLot;
use App\Models\ParkingSpace;
use App\Models\User;

it('lets the owner change a parking space status to maintenance', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ParkingSpace::factory()->forLot($lot)->create([
        'status' => ParkingSpaceStatus::Open->value,
    ]);

    $this->actingAs($owner)
        ->put(route('owner.parking-lots.spaces.update', [$lot, $space]), [
            'size' => $space->size,
            'status' => ParkingSpaceStatus::Maintenance->value,
        ])
        ->assertRedirect(route('owner.parking-lots.show', $lot));

    expect((int) $space->fresh()->status->value)->toBe(ParkingSpaceStatus::Maintenance->value);
});

it('lets the owner reopen a space from maintenance', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ParkingSpace::factory()->forLot($lot)->create([
        'status' => ParkingSpaceStatus::Maintenance->value,
    ]);

    $this->actingAs($owner)
        ->put(route('owner.parking-lots.spaces.update', [$lot, $space]), [
            'size' => $space->size,
            'status' => ParkingSpaceStatus::Open->value,
        ])
        ->assertRedirect(route('owner.parking-lots.show', $lot));

    expect((int) $space->fresh()->status->value)->toBe(ParkingSpaceStatus::Open->value);
});

it('rejects an invalid status value', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ParkingSpace::factory()->forLot($lot)->create();

    $this->actingAs($owner)
        ->put(route('owner.parking-lots.spaces.update', [$lot, $space]), [
            'size' => $space->size,
            'status' => 999,
        ])
        ->assertSessionHasErrors('status');

    expect((int) $space->fresh()->status->value)->toBe(ParkingSpaceStatus::Open->value);
});

it('blocks another owner from changing a parking space they do not own', function (): void {
    $owner = User::factory()->asOwner()->create();
    $otherOwner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($otherOwner)->create();
    $space = ParkingSpace::factory()->forLot($lot)->create();

    $this->actingAs($owner)
        ->put(route('owner.parking-lots.spaces.update', [$lot, $space]), [
            'size' => $space->size,
            'status' => ParkingSpaceStatus::Maintenance->value,
        ])
        ->assertForbidden();

    expect((int) $space->fresh()->status->value)->toBe(ParkingSpaceStatus::Open->value);
});

it('blocks non-owner roles from changing a parking space status', function (): void {
    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();
    $space = ParkingSpace::factory()->forLot($lot)->create();

    $this->actingAs($driver)
        ->put(route('owner.parking-lots.spaces.update', [$lot, $space]), [
            'size' => $space->size,
            'status' => ParkingSpaceStatus::Maintenance->value,
        ])
        ->assertForbidden();
});
