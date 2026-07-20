<?php

declare(strict_types=1);

use App\Models\ParkingLot;
use App\Models\User;

it('stores the booking_vehicle_id cookie after a successful booking', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();
    $start = futureQuarterHourStart();

    $payload = bookingPayload($start, 60);
    $payload['vehicle_id'] = 'DHAKA-METRO-KA-99-7777';

    $response = $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), $payload)
        ->assertRedirect();

    $response->assertPlainCookie('booking_vehicle_id', 'DHAKA-METRO-KA-99-7777');

    $cookie = $response->getCookie('booking_vehicle_id');
    expect($cookie)->not->toBeNull();
    expect($cookie->getMaxAge())->toBe(60 * 24 * 365);
    expect($cookie->isHttpOnly())->toBeFalse();
    expect($cookie->getSameSite())->toBe('lax');
});

it('attaches the booking_vehicle_id cookie to JSON booking responses', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();
    $start = futureQuarterHourStart();

    $payload = bookingPayload($start, 60);
    $payload['vehicle_id'] = 'DHAKA-METRO-KA-99-7777';

    $response = $this->actingAs($driver)
        ->postJson(route('driver.bookings.store', $lot), $payload)
        ->assertCreated();

    $response->assertPlainCookie('booking_vehicle_id', 'DHAKA-METRO-KA-99-7777');
});
