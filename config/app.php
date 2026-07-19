<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Demo Seeder Password
    |--------------------------------------------------------------------------
    |
    | Plaintext password used by the demo accounts created in
    | DatabaseSeeder. Only consulted in non-production environments; the
    | seeder will refuse to run when APP_ENV=production. Override per
    | environment via the SEED_PASSWORD env variable if needed.
    |
    */

    'seed_password' => env('SEED_PASSWORD', 'password'),

    /*
    |--------------------------------------------------------------------------
    | Bulk Seeder Volumes
    |--------------------------------------------------------------------------
    |
    | The DatabaseSeeder adds a second layer of synthetic data on top of the
    | curated demo accounts. These knobs control the size of that bulk layer
    | so you can dial the dataset up or down without editing code. Defaults
    | produce ~10 owners, ~50 drivers, ~30 lots, ~600 bookings, and ~250
    | reviews — enough to populate dashboards, map views, and the slot grid
    | without slowing `migrate:fresh --seed` noticeably.
    |
    */

    'seed_bulk_owners' => (int) env('SEED_BULK_OWNERS', 60),
    'seed_bulk_drivers' => (int) env('SEED_BULK_DRIVERS', 200),
    'seed_bulk_lots' => (int) env('SEED_BULK_LOTS', 120),
    'seed_bulk_lot_verified_ratio' => (float) env('SEED_BULK_LOT_VERIFIED_RATIO', 0.75),
    'seed_bulk_lot_rejected_ratio' => (float) env('SEED_BULK_LOT_REJECTED_RATIO', 0.10),
    'seed_bulk_bookings' => (int) env('SEED_BULK_BOOKINGS', 3000),
    'seed_bulk_reviews' => (int) env('SEED_BULK_REVIEWS', 1500),

    /*
    |--------------------------------------------------------------------------
    | Bangladesh Seeder Volume
    |--------------------------------------------------------------------------
    |
    | Density knob for the Bangladesh-only dataset appended by DatabaseSeeder.
    | The wave is anchored to real district coordinates and split across the
    | eight divisions. Each re-run tags itself with a unique `bd+wave` prefix
    | so the rows never collide with the world-wide bulk dataset above.
    |
    */

    'seed_bangladesh_per_division' => (int) env('SEED_BANGLADESH_PER_DIVISION', 6),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
