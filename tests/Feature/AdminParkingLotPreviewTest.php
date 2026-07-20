<?php

use App\Models\ParkingLot;
use App\Models\User;

it('blocks guests from previewing a lot', function (): void {
    $lot = ParkingLot::factory()->create();

    $this->get(route('admin.verification.preview', $lot))
        ->assertRedirect(route('login'));
});

it('blocks drivers from previewing a lot', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->create();

    $this->actingAs($driver)
        ->get(route('admin.verification.preview', $lot))
        ->assertForbidden();
});

it('blocks lot owners from previewing a lot', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create();

    $this->actingAs($owner)
        ->get(route('admin.verification.preview', $lot))
        ->assertForbidden();
});

it('lets an admin preview a pending lot', function (): void {
    $admin = User::factory()->asAdmin()->create();
    $lot = ParkingLot::factory()->create(['name' => 'Pending Plaza']);

    $this->actingAs($admin)
        ->get(route('admin.verification.preview', $lot))
        ->assertOk()
        ->assertSee('Admin Preview')
        ->assertSee('Pending Plaza')
        ->assertSee('Approve')
        ->assertSee('Reject')
        ->assertSee('Back to queue');
});

it('lets an admin preview a verified lot without showing approve/reject actions', function (): void {
    $admin = User::factory()->asAdmin()->create();
    $lot = ParkingLot::factory()->verified()->create(['name' => 'Verified Heights']);

    $response = $this->actingAs($admin)
        ->get(route('admin.verification.preview', $lot))
        ->assertOk();

    $response->assertSee('Admin Preview')
        ->assertSee('Verified Heights');

    // The Verified badge must render and the Approve/Reject forms must NOT.
    $body = $response->getContent();
    expect($body)->toContain('Verified');
    expect($body)->not->toContain(route('admin.verification.approve', $lot));
    expect($body)->not->toContain(route('admin.verification.reject', $lot));
});

it('lets an admin preview a rejected lot without showing approve/reject actions', function (): void {
    $admin = User::factory()->asAdmin()->create();
    $lot = ParkingLot::factory()->rejected()->create(['name' => 'Bounced Lot']);

    $response = $this->actingAs($admin)
        ->get(route('admin.verification.preview', $lot))
        ->assertOk();

    $response->assertSee('Admin Preview')
        ->assertSee('Bounced Lot');

    $body = $response->getContent();
    expect($body)->toContain('Rejected');
    // The "Pending"-only Approve/Reject forms must not render.
    expect($body)->not->toContain(route('admin.verification.approve', $lot));
    expect($body)->not->toContain(route('admin.verification.reject', $lot));
});

it('hides the admin chrome on the public show view for visitors', function (): void {
    $lot = ParkingLot::factory()->verified()->create(['name' => 'Public Park']);

    $this->get(route('parking-lots.show', $lot))
        ->assertOk()
        ->assertSee('Public Park')
        ->assertSee('Back to browse')
        ->assertDontSee('Admin Preview');
});

it('renders the admin map view for admins', function (): void {
    $admin = User::factory()->asAdmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.parking-lots.map'))
        ->assertOk()
        ->assertSee('All Parking Lots')
        ->assertSee('Back to queue')
        ->assertSee('parking-map', false)
        ->assertSee('map-data', false);
});

it('passes the focus lot id to the admin map view', function (): void {
    $admin = User::factory()->asAdmin()->create();
    $lot = ParkingLot::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.parking-lots.map', ['focus' => $lot->lot_id]))
        ->assertOk()
        ->assertSee('data-focus-lot-id="'.$lot->lot_id.'"', false);
});

it('exposes the verification status flag and legend on the admin map view', function (): void {
    $admin = User::factory()->asAdmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.parking-lots.map'))
        ->assertOk()
        ->assertSee('data-show-verification="1"', false)
        ->assertSee('parking-map-legend', false)
        ->assertSee('Verification status', false)
        ->assertSee('Verified', false)
        ->assertSee('Pending review', false)
        ->assertSee('Rejected', false);
});

it('includes verification_status on every lot in the map data payload', function (): void {
    $pending = ParkingLot::factory()->create(['name' => 'Pending Pin']);
    $verified = ParkingLot::factory()->verified()->create(['name' => 'Verified Pin']);
    $rejected = ParkingLot::factory()->rejected()->create(['name' => 'Rejected Pin']);

    $response = $this->getJson(route('parking-lots.map-data'))->assertOk();

    $byName = collect($response->json('lots'))->keyBy('name');

    expect($byName['Pending Pin']['verification_status'] ?? null)->toBe('pending');
    expect($byName['Verified Pin']['verification_status'] ?? null)->toBe('verified');
    expect($byName['Rejected Pin']['verification_status'] ?? null)->toBe('rejected');
});

it('blocks guests from the admin map view', function (): void {
    $this->get(route('admin.parking-lots.map'))
        ->assertRedirect(route('login'));
});

it('blocks drivers from the admin map view', function (): void {
    $driver = User::factory()->asDriver()->create();

    $this->actingAs($driver)
        ->get(route('admin.parking-lots.map'))
        ->assertForbidden();
});

it('blocks lot owners from the admin map view', function (): void {
    $owner = User::factory()->asOwner()->create();

    $this->actingAs($owner)
        ->get(route('admin.parking-lots.map'))
        ->assertForbidden();
});

it('surfaces the preview link per row but keeps the map as a single page-level action', function (): void {
    $admin = User::factory()->asAdmin()->create();
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->create(['name' => 'Action Plaza']);

    $response = $this->actingAs($admin)
        ->get(route('admin.verification.index'))
        ->assertOk()
        ->assertSee('Preview')
        ->assertSee(route('admin.verification.preview', $lot), false);

    // Per-row "View on map" anchor is gone — the admin layout exposes a single Map nav link instead.
    $body = $response->getContent();
    expect($body)->not->toContain(route('admin.parking-lots.map', ['focus' => $lot->lot_id]));
});
