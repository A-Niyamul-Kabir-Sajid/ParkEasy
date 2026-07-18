<?php

use App\Enums\ParkingLotVerificationStatus;
use App\Enums\ParkingSpaceStatus;
use App\Models\ParkingLot;
use App\Models\ParkingSpace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

it('shows the welcome page to guests', function (): void {
    get(route('home'))
        ->assertOk()
        ->assertSee('Find parking without the hassle')
        ->assertSee('Browse parking lots');
});

it('shows the welcome page to authenticated users with a dashboard link', function (): void {
    $driver = User::factory()->asDriver()->create();

    actingAs($driver)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Go to dashboard');
});

it('lets guests browse parking lots and only shows verified ones', function (): void {
    $owner = User::factory()->asOwner()->create();
    ParkingLot::factory()->forOwner($owner)->verified()->create(['name' => 'Verified Lot A']);
    ParkingLot::factory()->forOwner($owner)->create(['name' => 'Pending Lot B']);
    ParkingLot::factory()->forOwner($owner)->rejected()->create(['name' => 'Rejected Lot C']);

    get(route('parking-lots.browse'))
        ->assertOk()
        ->assertSee('Verified Lot A')
        ->assertSee('Show on map')
        ->assertDontSee('Pending Lot B')
        ->assertDontSee('Rejected Lot C');
});

it('filters verified parking lots by name when a search term is given', function (): void {
    $owner = User::factory()->asOwner()->create();
    ParkingLot::factory()->forOwner($owner)->verified()->create(['name' => 'Airport Garage']);
    ParkingLot::factory()->forOwner($owner)->verified()->create(['name' => 'City Center Parking']);

    get(route('parking-lots.browse', ['q' => 'Airport']))
        ->assertOk()
        ->assertSee('Airport Garage')
        ->assertDontSee('City Center Parking');
});

it('shows an empty-state message when no verified lot matches the search', function (): void {
    $owner = User::factory()->asOwner()->create();
    ParkingLot::factory()->forOwner($owner)->verified()->create(['name' => 'Airport Garage']);

    get(route('parking-lots.browse', ['q' => 'NowhereVille']))
        ->assertOk()
        ->assertSee('No verified parking lots match');
});

it('shows the detail page for a verified parking lot', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'name' => 'Airport Garage',
        'hourly_rate' => 75.50,
        'total_capacity' => 100,
        'available_spots' => 42,
    ]);

    get(route('parking-lots.show', $lot))
        ->assertOk()
        ->assertSee('Airport Garage')
        ->assertSee('৳75.50')
        ->assertSee('42 / 100')
        ->assertSee('Verified')
        ->assertSee('Managed by '.$owner->name);
});

it('returns 404 when viewing the detail page of a pending parking lot', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create([
        'name' => 'Pending Garage',
        'verification_status' => ParkingLotVerificationStatus::Pending->value,
    ]);

    get(route('parking-lots.show', $lot))->assertNotFound();
});

it('returns 404 when viewing the detail page of a rejected parking lot', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->rejected()->create([
        'name' => 'Rejected Garage',
    ]);

    get(route('parking-lots.show', $lot))->assertNotFound();
});

it('shows a login prompt for guests on the detail page', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create();

    get(route('parking-lots.show', $lot))
        ->assertOk()
        ->assertSee('Log in to book');
});

it('lists each configured parking space on the detail page', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create();

    ParkingSpace::factory()->forLot($lot)->create(['space_index' => 1, 'size' => 'standard']);
    ParkingSpace::factory()->forLot($lot)->create(['space_index' => 2, 'size' => 'compact']);
    ParkingSpace::factory()->forLot($lot)->create([
        'space_index' => 3,
        'size' => 'large',
        'status' => ParkingSpaceStatus::Maintenance->value,
    ]);

    get(route('parking-lots.show', $lot))
        ->assertOk()
        ->assertSee('Parking spaces')
        ->assertSee('Parking No 01')
        ->assertSee('Parking No 02')
        ->assertSee('Parking No 03')
        ->assertSee('Standard')
        ->assertSee('Compact')
        ->assertSee('Large')
        ->assertSee('Maintenance');
});

it('auto-creates parking spaces to match total_capacity when a lot is saved', function (): void {
    $owner = User::factory()->asOwner()->create();

    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'name' => 'Auto Sync Lot',
        'total_capacity' => 4,
        'default_space_size' => 'compact',
    ]);

    $lot->refresh();
    expect($lot->spaceCount())->toBe(4);

    $indexes = $lot->spaces()->orderBy('space_index')->pluck('space_index')->all();
    expect($indexes)->toBe([1, 2, 3, 4]);

    $sizes = $lot->spaces()->pluck('size')->unique()->values()->all();
    expect($sizes)->toBe(['compact']);

    $lot->update(['total_capacity' => 6]);
    expect($lot->refresh()->spaceCount())->toBe(6);

    $lot->update(['default_space_size' => 'large']);
    expect($lot->spaces()->pluck('size')->unique()->values()->all())->toBe(['large']);
});

it('does not duplicate spaces when a lot is updated without capacity changes', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create(['total_capacity' => 3]);

    $lot->refresh();
    $initialIds = $lot->spaces()->orderBy('space_index')->pluck('id')->all();
    expect($initialIds)->toHaveCount(3);

    $lot->update(['description' => 'Just a description tweak']);

    expect($lot->refresh()->spaceCount())->toBe(3);
    expect($lot->spaces()->orderBy('space_index')->pluck('id')->all())->toBe($initialIds);
});

it('renders every auto-generated parking space on the public lot detail page', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'name' => 'Full Plaza',
        'total_capacity' => 5,
        'default_space_size' => 'standard',
    ]);

    get(route('parking-lots.show', $lot))
        ->assertOk()
        ->assertSee('Parking spaces')
        ->assertSee('Parking No 01')
        ->assertSee('Parking No 02')
        ->assertSee('Parking No 03')
        ->assertSee('Parking No 04')
        ->assertSee('Parking No 05')
        ->assertDontSee('No parking spaces have been configured');
});
