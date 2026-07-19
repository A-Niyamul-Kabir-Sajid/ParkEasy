# ParkEasy — Project File Guide

> **What this document is.** A flat, opinionated map of every meaningful file in
> the ParkEasy Laravel 13 codebase: **what it does, where it lives, and what
> calls it / what it calls next**. Use it as a "where do I touch this?" index.
>
> **Audience.** New developers, code reviewers, and anyone doing a hand-off.

---

## Table of contents

1. [Top-level layout](#1-top-level-layout)
2. [Request lifecycle at a glance](#2-request-lifecycle-at-a-glance)
3. [Routing → Controllers map](#3-routing--controllers-map)
4. [Controllers by namespace](#4-controllers-by-namespace)
5. [Form Requests (validation)](#5-form-requests-validation)
6. [Models](#6-models)
7. [Services](#7-services)
8. [Middleware](#8-middleware)
9. [Authorization (Policies)](#9-authorization-policies)
10. [Notifications](#10-notifications)
11. [Enums](#11-enums)
12. [Custom Rules](#12-custom-rules)
13. [Observers](#13-observers)
14. [Console commands](#14-console-commands)
15. [Providers](#15-providers)
16. [Feature flow diagrams](#16-feature-flow-diagrams)
17. [Quick file index (A→Z)](#17-quick-file-index-az)

---

## 1. Top-level layout

```text
ParkEasy/
├── app/                          ← Laravel application code (PHP)
│   ├── Casts/                    ← Eloquent attribute casts (TimeOnly)
│   ├── Console/Commands/         ← Artisan commands (scheduler tasks)
│   ├── Enums/                    ← PHP 8 backed enums (role / status)
│   ├── Http/
│   │   ├── Controllers/          ← HTTP entry points (by role namespace)
│   │   ├── Middleware/           ← Role middleware
│   │   └── Requests/             ← Form Request validators
│   ├── Models/                   ← Eloquent models (User, Lot, Booking, …)
│   ├── Notifications/            ← Mail / DB notifications
│   ├── Observers/                ← Eloquent lifecycle hooks
│   ├── Policies/                 ← Authorization rules
│   ├── Providers/                ← AppServiceProvider
│   ├── Rules/                    ← Custom validation rules
│   └── Services/                 ← Domain services (pure logic, no HTTP)
├── bootstrap/
│   ├── app.php                   ← Laravel 13 "Application::configure()" root
│   ├── providers.php             ← Registers AppServiceProvider
│   └── cache/                    ← bootstrap cache
├── config/                       ← framework config (app, auth, db, mail…)
├── database/
│   ├── factories/                ← model factories for tests/seeders
│   ├── migrations/               ← schema history
│   ├── seeders/                  ← demo data
│   └── plsql/                    ← Oracle PL/SQL (helper package, triggers, procs, views)
├── docs/                         ← project documentation (this file lives here)
├── public/                       ← web root (index.php, build assets)
├── resources/
│   ├── css/                      ← Tailwind v4 entry
│   ├── js/                       ← Alpine / app entry
│   └── views/                    ← Blade templates (public, owner, driver, admin)
├── routes/
│   ├── web.php                   ← main HTTP routes
│   ├── auth.php                  ← login/register/logout routes
│   └── console.php               ← Artisan closures
├── storage/                      ← logs, cache, sessions, uploads
└── tests/                        ← Pest/PHPUnit Feature + Unit tests
```

---

## 2. Request lifecycle at a glance

Every authenticated HTTP request follows this chain:

```
Browser
  │
  ▼
public/index.php                  ← front controller
  │
  ▼
bootstrap/app.php                 ← Application::configure()
  │   - registers `web` middleware group (StartSession, ShareErrorsFromSession, VerifyCsrfToken…)
  │   - aliases `role` → EnsureUserHasRole::class
  │   - mounts routes/web.php and routes/auth.php
  │
  ▼
routes/web.php                    ← matches URL → [middleware] → Controller@method
  │
  ▼
App\Http\Middleware\EnsureUserHasRole  ← blocks off-role users (admin / owner / driver)
  │
  ▼
Controller                        ← thin orchestration
  │   - FormRequest validates input
  │   - Policy::authorize() checks permission
  │   - Service / Model does the work
  │   - returns view(...) or redirect()->with('status', …)
  │
  ▼
resources/views/<area>/...        ← Blade renders, Tailwind styles, Alpine hydrates
```

---

## 3. Routing → Controllers map

Routes are declared in **`routes/web.php`** (and `routes/auth.php` for login/register).
Three role-scoped groups sit behind `auth` + `role:<role>` middleware.

### 3.1 Public routes (no auth)

| Method | URI | Handler | Route name |
|---|---|---|---|
| GET | `/` | closure → `welcome` | `home` |
| GET | `/welcome` | closure → `welcome` | `welcome` |
| GET | `/parking-lots` | `Browse\ParkingLotController@index` | `parking-lots.browse` |
| GET | `/parking-lots/{parking_lot}` | `Browse\ParkingLotController@show` | `parking-lots.show` |
| GET | `/parking-lots-map/data` | `Driver\MapController@data` | `parking-lots.map-data` |

### 3.2 Authenticated (any role)

| Method | URI | Handler | Route name |
|---|---|---|---|
| GET | `/profile` | `ProfileController@edit` | `profile.edit` |
| PATCH | `/profile` | `ProfileController@update` | `profile.update` |
| DELETE | `/profile` | `ProfileController@destroy` | `profile.destroy` |
| GET | `/dashboard` | `DashboardRedirectController` (invokable) | `dashboard` |

### 3.3 `role:admin`

| Method | URI | Handler | Route name |
|---|---|---|---|
| GET | `/admin/dashboard` | `DashboardController@admin` | `admin.dashboard` |
| GET | `/admin/verification` | `Admin\ParkingLotVerificationController@index` | `admin.verification.index` |
| POST | `/admin/verification/{parking_lot}/approve` | `…@approve` | `admin.verification.approve` |
| POST | `/admin/verification/{parking_lot}/reject` | `…@reject` | `admin.verification.reject` |

### 3.4 `role:owner`

| Method | URI | Handler | Route name |
|---|---|---|---|
| GET | `/owner/dashboard` | `DashboardController@owner` | `owner.dashboard` |
| GET | `/owner/parking-lots` | `LotOwner\ParkingLotController@index` | `owner.parking-lots.index` |
| GET | `/owner/parking-lots/create` | `…@create` | `owner.parking-lots.create` |
| POST | `/owner/parking-lots` | `…@store` (uses `StoreParkingLotRequest`) | `owner.parking-lots.store` |
| GET | `/owner/parking-lots/{lot}` | `…@show` | `owner.parking-lots.show` |
| GET | `/owner/parking-lots/{lot}/edit` | `…@edit` | `owner.parking-lots.edit` |
| PUT | `/owner/parking-lots/{lot}` | `…@update` (`UpdateParkingLotRequest`) | `owner.parking-lots.update` |
| DELETE | `/owner/parking-lots/{lot}` | `…@destroy` | `owner.parking-lots.destroy` |
| GET | `/owner/parking-lots/{lot}/bookings` | `LotOwner\BookingController@index` | `owner.parking-lots.bookings` |
| GET | `/owner/parking-lots/{lot}/spaces/{space}/edit` | `LotOwner\ParkingSpaceController@edit` | `owner.parking-lots.spaces.edit` |
| PUT | `/owner/parking-lots/{lot}/spaces/{space}` | `…@update` (`UpdateParkingSpaceRequest`) | `owner.parking-lots.spaces.update` |
| DELETE | `/owner/parking-lots/{lot}/spaces/{space}` | `…@destroy` | `owner.parking-lots.spaces.destroy` |
| GET | `/owner/parking-lots/{lot}/spaces/{space}/bookings` | `…@bookings` | `owner.parking-lots.spaces.bookings` |
| POST | `/owner/parking-lots/{lot}/hours` | `LotOwner\HoursController@store` | `owner.parking-lots.hours.store` |
| DELETE | `/owner/parking-lots/{lot}/hours/{hour}` | `…@destroy` | `owner.parking-lots.hours.destroy` |

### 3.5 `role:driver`

| Method | URI | Handler | Route name |
|---|---|---|---|
| GET | `/driver/dashboard` | `DashboardController@driver` | `driver.dashboard` |
| GET | `/driver/map` | `Driver\MapController@index` | `driver.map` |
| GET | `/driver/bookings` | `Driver\BookingController@index` | `driver.bookings.index` |
| GET | `/driver/parking-lots/{lot}/book` | `…@create` | `driver.bookings.create` |
| POST | `/driver/parking-lots/{lot}/book` | `…@store` (`StoreBookingRequest`) | `driver.bookings.store` |
| GET | `/driver/parking-lots/{lot}/slots` | `Driver\SlotGridController@show` | `driver.bookings.slots` |
| GET | `/driver/bookings/{booking}` | `Driver\BookingController@show` | `driver.bookings.show` |
| POST | `/driver/bookings/{booking}/cancel` | `…@cancel` | `driver.bookings.cancel` |
| GET | `/driver/parking-lots/{lot}/review` | `Driver\ReviewController@create` | `driver.reviews.create` |
| POST | `/driver/parking-lots/{lot}/review` | `…@store` (`StoreReviewRequest`) | `driver.reviews.store` |

### 3.6 Authentication (`routes/auth.php`)

Laravel Breeze v2 stock routes, mounted under the `web` middleware group from
`bootstrap/app.php` via the `then:` closure.

| Route name | Purpose |
|---|---|
| `login` | show / submit login form |
| `logout` | destroy session |
| `register` | show / submit registration form |
| `password.request` / `.email` / `.reset` / `.store` / `.confirm` / `.update` | reset flow |
| `verification.notice` / `.verify` / `.send` | email verification |

All handled by `App\Http\Controllers\Auth\*` controllers.

---

## 4. Controllers by namespace

> Convention: each role namespace mirrors the URL prefix (`admin.`, `owner.`, `driver.`)
> plus a public `Browse\` for unauthenticated visitors.

### 4.1 `App\Http\Controllers` (top-level)

| File | Method | Purpose |
|---|---|---|
| `Controller.php` | — | Laravel base controller (empty). |
| `DashboardController.php` | `admin()` / `owner()` / `driver()` / `redirectForRole()` | Renders each role's dashboard. `owner()` delegates to `OwnerRevenueService` for the snapshot. `redirectForRole()` (kept for legacy use) is mirrored by the invokable `DashboardRedirectController`. |
| `DashboardRedirectController.php` | `__invoke()` | Reads `auth()->user()->role`, redirects to the role's `dashboardRouteName()`. Mounted at `GET /dashboard`. |
| `ProfileController.php` | `edit()` / `update()` / `destroy()` | Stock Breeze profile management. |

### 4.2 `App\Http\Controllers\Admin`

| File | Methods | Purpose |
|---|---|---|
| `ParkingLotVerificationController.php` | `index`, `approve`, `reject` | Lists pending lots, lets the admin approve or reject (with mandatory reason). On reject fires `ParkingLotRejectedNotification`. |

### 4.3 `App\Http\Controllers\Auth` (Breeze)

`AuthenticatedSessionController`, `RegisteredUserController`, `PasswordController`,
`NewPasswordController`, `PasswordResetLinkController`, `EmailVerificationPromptController`,
`VerifyEmailController`, `EmailVerificationNotificationController`, `ConfirmablePasswordController`,
plus `Request` validators under `App\Http\Requests\Auth`. They call
`$request->session()->regenerate()` / `auth()->logout()` / `$request->session()->invalidate()`
to manage the auth session — see `docs/session_cookies.md`.

### 4.4 `App\Http\Controllers\Browse`

| File | Methods | Purpose |
|---|---|---|
| `ParkingLotController.php` | `index()`, `show()` | Public browse + lot detail page. `show()` calls `ParkingLotSlotGridService` to build the per-space × 15-min slot grid. |

### 4.5 `App\Http\Controllers\Driver`

| File | Methods | Purpose |
|---|---|---|
| `BookingController.php` | `create()`, `store()` (transactional `lockForUpdate`), `index()`, `show()`, `cancel()` | Driver-side booking lifecycle. Decrements `parking_lots.available_spots` on create and increments it on cancel. Notifies owner + driver. |
| `MapController.php` | `index()`, `data()` | Renders the map shell, then JSON endpoint returns verified lots + live availability via `ParkingLotAvailabilityService`. |
| `SlotGridController.php` | `show()` | JSON endpoint: returns the slot grid for a given date via `ParkingLotSlotGridService`. Used by the JS picker. |
| `ReviewController.php` | `create()`, `store()` | Lets a driver review a verified lot (`ReviewPolicy::create`). |

### 4.6 `App\Http\Controllers\LotOwner`

| File | Methods | Purpose |
|---|---|---|
| `ParkingLotController.php` | `index`, `create`, `store`, `show`, `edit`, `update`, `destroy` | Full CRUD on the owner's own lots (`ownedBy()` scope + `ParkingLotPolicy`). `show()` preloads spaces + latest 50 bookings and groups active bookings by `space_index`. |
| `ParkingSpaceController.php` | `edit`, `bookings`, `update`, `destroy` | Edit one space, list its bookings, soft-style delete (refuses if there are active bookings). |
| `BookingController.php` | `index` | Owner-facing paginated list of bookings for one of their lots. |
| `HoursController.php` | `store`, `destroy` | Per-date operating-hour overrides (stored in `parking_lots_hours` via `ParkingLotHour::updateOrCreate`). |

---

## 5. Form Requests (validation)

All live under `app/Http/Requests/`. They auto-validate before the controller method runs.

| Path | Used by | Validates |
|---|---|---|
| `ProfileUpdateRequest.php` | `ProfileController@update` | name, email (unique except self) |
| `Auth\*` | Breeze auth controllers | login, register, password flows |
| `StoreParkingLotRequest.php` | `LotOwner\ParkingLotController@store` | name, address, lat/lng, hourly_rate, total_capacity |
| `UpdateParkingLotRequest.php` | `LotOwner\ParkingLotController@update` | same as store, partial-tolerant |
| `Admin\RejectParkingLotRequest.php` | `Admin\ParkingLotVerificationController@reject` | `reason` required |
| `Booking\StoreBookingRequest.php` | `Driver\BookingController@store` | start_time, end_time (QuarterHour + WithinOperatingHours), space_index |
| `LotOwner\UpdateParkingSpaceRequest.php` | `LotOwner\ParkingSpaceController@update` | size, status (ParkingSpaceStatus enum) |
| `Review\StoreReviewRequest.php` | `Driver\ReviewController@store` | rating 1–5, optional comment |

---

## 6. Models

| Model | File | Table | Notable relationships / scopes |
|---|---|---|---|
| `User` | `app/Models/User.php` | `users` | `parkingLots()` hasMany, `bookings()` hasMany (as driver), `reviews()` hasMany. Helpers: `isAdmin()`, `isOwner()`, `isDriver()`. Casts `role` to `UserRole` enum. |
| `ParkingLot` | `app/Models/ParkingLot.php` | `parking_lots` | `owner()` belongsTo(User), `spaces()` hasMany, `bookings()` hasMany, `reviews()` hasMany, `hours()` hasMany. Scopes: `ownedBy(User)`, `verified()`. Casts `verification_status` to enum. |
| `ParkingSpace` | `app/Models/ParkingSpace.php` | `parking_spaces` | `parkingLot()` belongsTo. Casts `status` to `ParkingSpaceStatus`. |
| `ParkingLotHour` | `app/Models/ParkingLotHour.php` | `parking_lots_hours` | `parkingLot()` belongsTo; per-date override rows. |
| `Booking` | `app/Models/Booking.php` | `bookings` | `driver()`, `parkingLot()` belongsTo. Casts `status` to `BookingStatus`, `start_time`/`end_time` to `datetime`. Business method `totalCost()` multiplies hours × `lot.hourly_rate`. |
| `Review` | `app/Models/Review.php` | `reviews` | `driver()`, `parkingLot()` belongsTo. |

```
User ──< ParkingLot ──< ParkingSpace
              │
              ├──< ParkingLotHour
              ├──< Booking >── User (driver)
              └──< Review   >── User (driver)
```

---

## 7. Services

All services are plain PHP classes, injected via constructor into controllers
(Laravel auto-resolves). They contain no HTTP awareness.

| File | Class | Methods | Purpose |
|---|---|---|---|
| `app/Services/ParkingLotAvailabilityService.php` | `ParkingLotAvailabilityService` | `availableSpotsForMany(Collection $lots)`, `availableSpotsNow(ParkingLot $lot)` | Reconciles the stored `available_spots` column with live counts of `Booking::Active`. Returns live numbers for the map and detail pages. |
| `app/Services/OwnerRevenueService.php` | `OwnerRevenueService` | `snapshotFor(User $owner): array` | Returns `{lifetime, this_month, completed_bookings, upcoming_bookings}` for the owner dashboard. |
| `app/Services/ParkingLotSlotGridService.php` | `ParkingLotSlotGridService` | `buildForDate(ParkingLot $lot, Carbon $date): array` | Builds `{lot_id, date, open_time, close_time, slot_minutes, spaces:[{index, status, slots:[{start, end, status}]}]}` — 15-minute granularity. Slot statuses: `free`, `booked`, `closed` (outside operating hours), `past`. |

---

## 8. Middleware

`bootstrap/app.php` aliases **`role` → `App\Http\Middleware\EnsureUserHasRole`**.

| File | Behaviour |
|---|---|
| `app/Http/Middleware/EnsureUserHasRole.php` | Reads `auth()->user()->role` and 403s if it doesn't match the parameter. Used as `role:admin`, `role:owner`, `role:driver`. |

Standard Laravel web middleware (`EncryptCookies`, `AddQueuedCookiesToResponse`,
`StartSession`, `ShareErrorsFromSession`, `VerifyCsrfToken`, `SubstituteBindings`)
is applied by the `web` group to every route in `routes/web.php`.

---

## 9. Authorization (Policies)

Mapped automatically by Laravel via the `User` ownership of the model.

| File | Gates | Notes |
|---|---|---|
| `app/Policies/ParkingLotPolicy.php` | `view`, `update`, `delete`, `verify` | `view/update/delete` allow only the owner; `verify` only admins. |
| `app/Policies/BookingPolicy.php` | `view`, `cancel` | Driver can only see/cancel their own bookings; owner can `view` bookings on their lots. |
| `app/Policies/ReviewPolicy.php` | `create` | Drivers only, and only on verified lots they have at least one completed booking for. |

---

## 10. Notifications

| File | Channel | Trigger |
|---|---|---|
| `BookingConfirmedNotification.php` | `mail` + `database` | Sent to **owner** when a driver cancels (booking is freed) or completes. |
| `BookingReceivedNotification.php` | `mail` + `database` | Sent to **driver** on successful booking creation. |
| `ParkingLotRejectedNotification.php` | `mail` + `database` | Sent to **owner** when admin rejects with reason. |

All extend `Illuminate\Notifications\Notification`.

---

## 11. Enums

All are PHP 8 backed enums under `app/Enums/`.

| Enum | Cases (label → int code) |
|---|---|
| `UserRole` | `Admin = 10`, `Owner = 20`, `Driver = 30`. Provides `dashboardRouteName()`. |
| `BookingStatus` | `Active = 10`, `Cancelled = 20`, `Completed = 30`. |
| `ParkingLotVerificationStatus` | `Pending = 10`, `Verified = 20`, `Rejected = 30`. |
| `ParkingSpaceStatus` | `Available = 10`, `Unavailable = 20`, `Maintenance = 30`. |

> Codes mirror `database/plsql/00_helpers.sql` (`plsql_enums.*_to_code`).

---

## 12. Custom Rules

| File | Used in | Logic |
|---|---|---|
| `app/Rules/QuarterHour.php` | `Booking\StoreBookingRequest` | Rejects `start_time`/`end_time` not on a 00/15/30/45 boundary. |
| `app/Rules/WithinOperatingHours.php` | `Booking\StoreBookingRequest` | Rejects ranges that fall outside the lot's operating window or any per-date override in `ParkingLotHour`. |

---

## 13. Observers

| File | Model hooked | When |
|---|---|---|
| `app/Observers/ParkingLotObserver.php` | `ParkingLot` | `created` → seeds `ParkingSpace` rows (1 per `total_capacity`). Keeps capacity in sync if the owner edits total capacity. |

Registered inside `AppServiceProvider::boot()`.

---

## 14. Console commands

| File | Signature | Purpose |
|---|---|---|
| `app/Console/Commands/CompleteExpiredBookings.php` | `parkeasy:bookings:complete-expired` | Sweeps `Booking::Active` rows whose `end_time` has passed → marks `Completed`, increments `parking_lots.available_spots`. |
| `app/Console/Commands/SyncParkingSpaces.php` | `parkeasy:spaces:sync` | Reconciles `parking_spaces` row count with `parking_lots.total_capacity` after manual edits. |

Both should be scheduled (every minute / every five minutes) via `routes/console.php`
or the OS-level scheduler.

---

## 15. Providers

| File | Purpose |
|---|---|
| `app/Providers/AppServiceProvider.php` | Registers `ParkingLotObserver`, binds any app singletons. |
| `bootstrap/providers.php` | Loads `App\Providers\AppServiceProvider`. |

---

## 16. Feature flow diagrams

### 16.1 Driver books a space

```
Driver clicks "Book"
  │
  ▼
GET  /driver/parking-lots/{lot}/book          → Driver\BookingController@create
  │   - loads lot + pre-filled form
  ▼
POST /driver/parking-lots/{lot}/book          → Driver\BookingController@store
  │   - StoreBookingRequest
  │       ├─ QuarterHour rule
  │       └─ WithinOperatingHours rule
  │   - DB::transaction(
  │       ParkingLot::lockForUpdate()->find(...)
  │       ├─ if available_spots < 1 → abort 409
  │       ├─ Booking::create([...])
  │       └─ $lot->decrement('available_spots')
  │   - $driver->notify(BookingReceivedNotification)
  │   - $owner->notify(BookingConfirmedNotification)
  │   - redirect → driver.bookings.show with flash 'status'
  ▼
resources/views/driver/bookings/show.blade.php
```

### 16.2 Driver views map

```
Driver visits /driver/map
  │
  ▼
GET /driver/map                                 → Driver\MapController@index
  │   - returns empty shell
  ▼
GET /parking-lots-map/data                      → Driver\MapController@data
  │   - ParkingLot::where(verified)->withAvg('reviews')->withCount('reviews')
  │   - ParkingLotAvailabilityService::availableSpotsForMany($lots)
  │   - returns JSON (lot_id, lat, lng, available_spots, …)
  ▼
resources/views/driver/map.blade.php  (Alpine fetches + renders markers)
```

### 16.3 Lot owner creates a lot

```
Owner visits /owner/parking-lots/create
  │
  ▼
GET  /owner/parking-lots/create                  → LotOwner\ParkingLotController@create
  │
  ▼
POST /owner/parking-lots                         → LotOwner\ParkingLotController@store
  │   - StoreParkingLotRequest
  │   - $data['owner_id']            = $request->user()->id
  │   - $data['verification_status'] = ParkingLotVerificationStatus::Pending
  │   - ParkingLot::create($data)
  │   - ParkingLotObserver::created → seeds ParkingSpace rows
  ▼
redirect → owner.parking-lots.index with flash 'Parking lot submitted for verification.'
```

### 16.4 Admin verifies a lot

```
Admin visits /admin/verification
  │
  ▼
GET  /admin/verification                         → Admin\ParkingLotVerificationController@index
  │   - pending lots + 5 most recent decisions
  │
  ├─► POST /admin/verification/{lot}/approve     → …@approve
  │       - authorize('verify', $lot)
  │       - set verification_status = Verified
  │
  └─► POST /admin/verification/{lot}/reject      → …@reject
          - RejectParkingLotRequest (reason required)
          - authorize('verify', $lot)
          - set verification_status = Rejected, rejection_reason = $reason
          - $owner->notify(ParkingLotRejectedNotification)
```

### 16.5 Authentication lifecycle

```
GET  /login           → Auth\AuthenticatedSessionController@create
POST /login           → Auth\AuthenticatedSessionController@store
                          - validate credentials
                          - Auth::attempt(...)
                          - $request->session()->regenerate()    ← mitigates fixation
                          - redirect to /dashboard → role redirect

POST /logout          → Auth\AuthenticatedSessionController@destroy
                          - Auth::guard('web')->logout()
                          - $request->session()->invalidate()
                          - $request->session()->regenerateToken()
                          - redirect → /

GET  /register        → Auth\RegisteredUserController@create
POST /register        → Auth\RegisteredUserController@store
                          - create user (role = Driver by default)
                          - Auth::login($user)
                          - $request->session()->regenerate()
                          - email-verification flow (Breeze v2)
```

---

## 17. Quick file index (A→Z)

```
App-level PHP
├── app/Casts/TimeOnly.php                     ← DB time → H:i string
├── app/Console/Commands/
│   ├── CompleteExpiredBookings.php            ← sweep active→completed
│   └── SyncParkingSpaces.php                  ← fix lot/space counts
├── app/Enums/
│   ├── BookingStatus.php                      ← Active/Cancelled/Completed
│   ├── ParkingLotVerificationStatus.php       ← Pending/Verified/Rejected
│   ├── ParkingSpaceStatus.php                 ← Available/Unavailable/Maintenance
│   └── UserRole.php                           ← Admin/Owner/Driver
├── app/Http/Controllers/Controller.php        ← base controller
├── app/Http/Controllers/DashboardController.php
├── app/Http/Controllers/DashboardRedirectController.php
├── app/Http/Controllers/ProfileController.php ← Breeze profile
├── app/Http/Controllers/Admin/ParkingLotVerificationController.php
├── app/Http/Controllers/Auth/* (10 files)     ← Breeze auth
├── app/Http/Controllers/Browse/ParkingLotController.php
├── app/Http/Controllers/Driver/
│   ├── BookingController.php
│   ├── MapController.php
│   ├── ReviewController.php
│   └── SlotGridController.php
├── app/Http/Controllers/LotOwner/
│   ├── BookingController.php
│   ├── HoursController.php
│   ├── ParkingLotController.php
│   └── ParkingSpaceController.php
├── app/Http/Middleware/EnsureUserHasRole.php
├── app/Http/Requests/
│   ├── Auth/                                  ← Breeze auth requests
│   ├── Admin/RejectParkingLotRequest.php
│   ├── Booking/StoreBookingRequest.php
│   ├── LotOwner/UpdateParkingSpaceRequest.php
│   ├── ProfileUpdateRequest.php
│   ├── Review/StoreReviewRequest.php
│   ├── StoreParkingLotRequest.php
│   └── UpdateParkingLotRequest.php
├── app/Models/
│   ├── Booking.php
│   ├── ParkingLot.php
│   ├── ParkingLotHour.php
│   ├── ParkingSpace.php
│   ├── Review.php
│   └── User.php
├── app/Notifications/
│   ├── BookingConfirmedNotification.php
│   ├── BookingReceivedNotification.php
│   └── ParkingLotRejectedNotification.php
├── app/Observers/ParkingLotObserver.php
├── app/Policies/
│   ├── BookingPolicy.php
│   ├── ParkingLotPolicy.php
│   └── ReviewPolicy.php
├── app/Providers/AppServiceProvider.php
├── app/Rules/
│   ├── QuarterHour.php
│   └── WithinOperatingHours.php
└── app/Services/
    ├── OwnerRevenueService.php
    ├── ParkingLotAvailabilityService.php
    └── ParkingLotSlotGridService.php

Bootstrap / config / routes
├── bootstrap/app.php                           ← Application::configure()
├── bootstrap/providers.php                     ← AppServiceProvider
├── config/*                                    ← framework config
├── routes/web.php                              ← role-scoped HTTP routes
├── routes/auth.php                             ← login/register/logout
└── routes/console.php                          ← Artisan closures

Database
├── database/factories/                         ← model factories
├── database/migrations/                        ← schema
├── database/seeders/                           ← demo data
└── database/plsql/                             ← Oracle PL/SQL layer
    ├── 00_helpers.sql                          ← plsql_enums package
    ├── 01_triggers.sql
    ├── 02_functions.sql
    ├── 03_procedures.sql
    ├── 04_views.sql
    └── 05_grants.sql

Frontend
├── resources/css/app.css                       ← Tailwind v4 entry
├── resources/js/app.js                         ← Alpine + app entry
└── resources/views/                            ← Blade templates
    ├── welcome.blade.php
    ├── public/parking-lots/{index,show}.blade.php
    ├── owner/parking-lots/{index,create,show,edit,bookings}.blade.php
    ├── owner/parking-lots/spaces/{edit,bookings}.blade.php
    ├── driver/{dashboard,map}.blade.php
    ├── driver/bookings/{create,index,show}.blade.php
    ├── driver/reviews/create.blade.php
    ├── admin/verification/index.blade.php
    ├── dashboard/{admin,owner,driver}.blade.php
    ├── profile/{edit,partials/*}.blade.php
    └── layouts/{navigation,guest,app}.blade.php

Tests
├── tests/Feature/*                             ← end-to-end (Pest)
├── tests/Unit/*                                ← isolated unit (Pest)
└── tests/Pest.php                              ← Pest config

Docs
├── ARCHITECTURE.md                             ← high-level overview
├── AGENTS.md                                   ← AI agent guidelines
├── ADMIN_LOGIN.md
├── docs/ProjectFileGuide.md                    ← THIS FILE
├── docs/PLSQL_CALLING_FLOW.md                  ← Oracle PL/SQL contract
└── docs/session_cookies.md                     ← session & cookie usage
```

---

## Where to start when…

| You want to… | Touch this file first |
|---|---|
| Add a new public lot page | `routes/web.php` → `Browse\ParkingLotController` → `resources/views/public/parking-lots/*` |
| Add a new owner action | `routes/web.php` (role:owner group) → `LotOwner\…` → `ParkingLotPolicy` |
| Add a new driver action | `routes/web.php` (role:driver group) → `Driver\…` → relevant Policy |
| Change the booking lifecycle | `Driver\BookingController` + `Booking` model + `CompleteExpiredBookings` console command |
| Change pricing logic | `Booking::totalCost()` in `app/Models/Booking.php` |
| Change the map data shape | `Driver\MapController@data` + `ParkingLotAvailabilityService` |
| Change slot grid rules | `ParkingLotSlotGridService` |
| Change validation rules | `app/Http/Requests/*` + `app/Rules/*` |
| Change role routing | `routes/web.php` + `UserRole::dashboardRouteName()` |
| Add a new role | `app/Enums/UserRole.php` + `routes/web.php` + `EnsureUserHasRole` |
| Change auth flow | `Auth\*` controllers + `bootstrap/app.php` |
| Add Oracle PL/SQL mutations | `database/plsql/03_procedures.sql` + `Services/Plsql/*` |
