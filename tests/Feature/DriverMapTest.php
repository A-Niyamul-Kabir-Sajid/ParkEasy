<?php

use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the driver map page for authenticated drivers', function (): void {
    $driver = User::factory()->asDriver()->create();

    $this->actingAs($driver)
        ->get(route('driver.map'))
        ->assertOk()
        ->assertSee('id="parking-map"', false);
});

it('blocks non-driver roles from the driver map page', function (): void {
    $owner = User::factory()->asOwner()->create();

    $this->actingAs($owner)
        ->get(route('driver.map'))
        ->assertForbidden();
});

it('requires authentication to render the map page', function (): void {
    $this->get(route('driver.map'))
        ->assertRedirect(route('login'));
});

it('returns all lots from the JSON data endpoint', function (): void {
    $driver = User::factory()->asDriver()->create();
    $owner = User::factory()->asOwner()->create();

    ParkingLot::factory()->forOwner($owner)->verified()->create([
        'name' => 'Verified Spot',
        'latitude' => 23.78,
        'longitude' => 90.42,
        'hourly_rate' => 80.0,
        'total_capacity' => 30,
        'available_spots' => 20,
    ]);
    ParkingLot::factory()->forOwner($owner)->create([
        'name' => 'Pending Spot',
        'latitude' => 23.79,
        'longitude' => 90.43,
    ]);

    $response = $this->actingAs($driver)
        ->getJson(route('parking-lots.map-data'))
        ->assertOk();

    $payload = $response->json('lots');
    expect(collect($payload)->pluck('name'))->toContain('Verified Spot')
        ->and(collect($payload)->pluck('name'))->toContain('Pending Spot');
});

it('exposes averaged rating and review count in the JSON endpoint', function (): void {
    $driver = User::factory()->asDriver()->create();
    $otherDriver = User::factory()->asDriver()->create();
    $owner = User::factory()->asOwner()->create();

    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'available_spots' => 5,
        'total_capacity' => 10,
    ]);

    $lot->refresh();
    $space = $lot->spaces()->first();

    $bookingA = Booking::factory()->completed()->create([
        'user_id' => $driver->user_id,
        'space_id' => $space->space_id,
    ]);
    $bookingB = Booking::factory()->completed()->create([
        'user_id' => $otherDriver->user_id,
        'space_id' => $space->space_id,
    ]);

    Review::factory()->create([
        'booking_id' => $bookingA->booking_id,
        'rating' => 5,
    ]);
    Review::factory()->create([
        'booking_id' => $bookingB->booking_id,
        'rating' => 3,
    ]);

    $payload = $this->actingAs($driver)
        ->getJson(route('parking-lots.map-data'))
        ->assertOk()
        ->json('lots');

    $match = collect($payload)->firstWhere('id', $lot->lot_id);
    expect($match)->not->toBeNull();
    expect((float) $match['avg_rating'])->toBe(4.0);
    expect($match['review_count'])->toBe(2);
});

it('produces show and book URLs in the JSON endpoint', function (): void {
    $driver = User::factory()->asDriver()->create();
    $owner = User::factory()->asOwner()->create();

    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create();

    $payload = $this->actingAs($driver)
        ->getJson(route('parking-lots.map-data'))
        ->assertOk()
        ->json('lots');

    expect($payload[0]['show_url'])->toBe(route('parking-lots.show', $lot));
    expect($payload[0]['book_url'])->toBe(route('driver.bookings.create', $lot));
});

it('allows guests to fetch the JSON data endpoint', function (): void {
    $owner = User::factory()->asOwner()->create();

    ParkingLot::factory()->forOwner($owner)->verified()->create([
        'name' => 'Public Spot',
    ]);

    $response = $this->getJson(route('parking-lots.map-data'))->assertOk();

    expect(collect($response->json('lots'))->pluck('name'))->toContain('Public Spot');
});
