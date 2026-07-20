<?php

use Illuminate\Support\Facades\Route;

/**
 * Route names that MUST be reachable only by authenticated users.
 * Anything that exposes owner/driver/admin data, the user's own profile,
 * email-verification, password confirm, or the dashboard redirector
 * belongs on this allow-list.
 */
$protectedNames = [
    'dashboard',
    'profile.edit',
    'profile.update',
    'profile.destroy',
    'verification.notice',
    'verification.verify',
    'verification.send',
    'password.confirm',
    'password.update',
];

it('guards every non-public route with the auth middleware', function () use ($protectedNames): void {
    $routes = collect(Route::getRoutes())
        ->reject(fn ($route) => $route->getName() === null)
        ->reject(fn ($route) => str_starts_with((string) $route->getName(), 'passport')
            || str_starts_with((string) $route->getName(), 'ignition')
            || str_starts_with((string) $route->getName(), 'sanctum'));

    $offenders = $routes
        ->filter(function ($route) use ($protectedNames): bool {
            $name = (string) $route->getName();

            $isRoleScoped = str_starts_with($name, 'admin.')
                || str_starts_with($name, 'owner.')
                || str_starts_with($name, 'driver.');

            if (! $isRoleScoped && ! in_array($name, $protectedNames, true)) {
                return false;
            }

            $middleware = collect($route->gatherMiddleware())
                ->map(fn ($m) => is_string($m) ? $m : (is_object($m) && method_exists($m, 'name') ? $m->name() : ''));

            return ! $middleware->contains('auth');
        })
        ->map(fn ($route) => $route->getName().' [middleware: '.implode(', ', $route->gatherMiddleware()).']')
        ->values()
        ->all();

    expect($offenders)->toBe(
        [],
        sprintf(
            "The following routes are not protected by the 'auth' middleware:\n  - %s",
            implode("\n  - ", $offenders),
        ),
    );
});

it('redirects unauthenticated visitors to login on every non-public route', function (): void {
    $protectedNames = [
        'dashboard',
        'profile.edit',
        'verification.notice',
        'password.confirm',
        'admin.dashboard',
        'admin.verification.index',
        'owner.dashboard',
        'owner.parking-lots.index',
        'driver.dashboard',
        'driver.map',
        'driver.bookings.index',
    ];

    foreach ($protectedNames as $name) {
        $uri = route($name);

        // Strip the absolute URL down to path + query so the test runner hits
        // the in-memory application via the request stack.
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        $this->get($path)
            ->assertRedirect(route('login'));
    }
});
