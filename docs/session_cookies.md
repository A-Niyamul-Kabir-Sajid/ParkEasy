# Sessions & Cookies in ParkEasy

This document maps every place sessions and cookies are created, read, mutated, or consumed in the ParkEasy Laravel 13 codebase. Cookies beyond the framework-default session/CSRF cookies (e.g. third-party cookies) are not used directly in this project — every reference below is to the framework-managed session and its flash data.

---

## 1. Where sessions/cookies are configured

| Concern | File | Notes |
|---|---|---|
| Session driver, lifetime, cookie name/path/domain, `secure`, `http_only`, `same_site`, `partitioned`, serialization | `config/session.php` | Driver defaults to `database` (env `SESSION_DRIVER`); cookie name defaults to `Str::slug(APP_NAME).'-session'`; table is `sessions`. |
| Web middleware (which actually enables the session, CSRF, encryption of cookies, queueing of cookies on the response) | `bootstrap/app.php` | Routes in `routes/web.php` and `routes/auth.php` are loaded under the `web` middleware group, so `StartSession`, `AddQueuedCookiesToResponse`, `EncryptCookies`, and `VerifyCsrfToken` apply automatically. No custom middleware is registered in `bootstrap/app.php`. |
| Session storage (DB driver) | `database/migrations/0001_01_01_000000_create_users_table.php` (typical Laravel install) | Creates the `sessions` table used by the `database` driver. |

---

## 2. Authentication session lifecycle (login / logout / password confirm)

These are the only places that explicitly call `$request->session()` for control flow (regenerate/invalidate).

| File | Line(s) | Call | Purpose |
|---|---|---|---|
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | 29 | `$request->session()->regenerate();` | After successful login (`store`), regenerates the session ID to prevent session fixation. |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | 41 | `$request->session()->invalidate();` | On logout (`destroy`), flushes the session data and removes the session cookie from the browser. |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | 43 | `$request->session()->regenerateToken();` | On logout, rotates the CSRF token so the old one cannot be reused. |
| `app/Http/Controllers/Auth/ConfirmablePasswordController.php` | 36 | `$request->session()->put('auth.password_confirmed_at', time());` | Stores a session timestamp marking when the user re-confirmed their password (consumed by `password.confirm` middleware). |
| `app/Http/Controllers/ProfileController.php` | 55 | `$request->session()->invalidate();` | After account deletion (`destroy`), invalidates the session so the deleted user is fully signed out. |
| `app/Http/Controllers/ProfileController.php` | 56 | `$request->session()->regenerateToken();` | After account deletion, rotates the CSRF token. |

Routes that trigger the above:

- `routes/auth.php` — `GET/POST login` (lines 20–23), `POST logout` (line 57), `GET/POST confirm-password` (lines 50–53), `PUT password` (line 55).

---

## 3. Flash data via `->with(...)` (one-shot session messages)

`return back()->with('status', '...')` and `return redirect()->with('status', '...')` flash a key/value to the session that is available only on the next request (typically consumed by Blade `@session('status')` / `session('status')`).

| File | Line(s) | Flash key | Triggered by |
|---|---|---|---|
| `app/Http/Controllers/ProfileController.php` | 37 | `status` = `profile-updated` | Profile info saved. |
| `app/Http/Controllers/Auth/PasswordController.php` | 27 | `status` = `password-updated` | Password changed via profile page. |
| `app/Http/Controllers/Auth/PasswordResetLinkController.php` | 41 | `status` = reset link status (translated) | "Forgot password" email sent. |
| `app/Http/Controllers/Auth/NewPasswordController.php` | 59 | `status` = password reset status (translated) | Successful password reset. |
| `app/Http/Controllers/Auth/EmailVerificationNotificationController.php` | 22 | `status` = `verification-link-sent` | Verification email re-sent. |
| `app/Http/Controllers/LotOwner/ParkingLotController.php` | 44 | `status` = "Parking lot submitted for verification." | Owner creates a lot. |
| `app/Http/Controllers/LotOwner/ParkingLotController.php` | 87 | `status` = "Parking lot updated." | Owner edits a lot. |
| `app/Http/Controllers/LotOwner/ParkingLotController.php` | 98 | `status` = "Parking lot deleted." | Owner deletes a lot. |
| `app/Http/Controllers/LotOwner/ParkingSpaceController.php` | 59 | `status` = `"Space #{$space->space_index} updated."` | Owner updates a parking space. |
| `app/Http/Controllers/LotOwner/ParkingSpaceController.php` | 76 | `status` = `"Space #{$space->space_index} has active bookings and cannot be deleted."` | Owner tries to delete a space with live bookings. |
| `app/Http/Controllers/LotOwner/ParkingSpaceController.php` | 84 | `status` = `"Space #{$index} deleted."` | Owner deletes a parking space. |
| `app/Http/Controllers/LotOwner/HoursController.php` | 48 | `status` = "Operating hours updated for {date}." | Owner updates operating-hour override. |
| `app/Http/Controllers/LotOwner/HoursController.php` | 65 | `status` = "Override removed." | Owner deletes an hour override. |
| `app/Http/Controllers/Admin/ParkingLotVerificationController.php` | 47 | `status` = "Only pending lots can be approved." | Admin tries to approve a non-pending lot. |
| `app/Http/Controllers/Admin/ParkingLotVerificationController.php` | 56 | `status` = "Parking lot approved." | Admin approves a lot. |
| `app/Http/Controllers/Admin/ParkingLotVerificationController.php` | 66 | `status` = "Only pending lots can be rejected." | Admin tries to reject a non-pending lot. |
| `app/Http/Controllers/Admin/ParkingLotVerificationController.php` | 82 | `status` = "Parking lot rejected." | Admin rejects a lot. |
| `app/Http/Controllers/Driver/BookingController.php` | 143 | `status` = "Booking confirmed." | Driver confirms a pending booking. |
| `app/Http/Controllers/Driver/BookingController.php` | 184 | `status` = "Booking cancelled." | Driver cancels a booking. |
| `app/Http/Controllers/Driver/ReviewController.php` | 43 | `status` = "Thanks for your review!" | Driver submits a review. |

> Note: `->with('owner')`, `->with('driver')`, `->with('parkingLot')` on query builders are **Eloquent eager-loads**, not session flashes — they only appear in `grep` because of the shared method name.

---

## 4. Validation error bag (session-backed)

Laravel's `ValidationException::withMessages(...)` and `$request->validateWithBag(...)` push errors into the session under named error bags. ParkEasy uses:

| File | Line | Call | Purpose |
|---|---|---|---|
| `app/Http/Controllers/Auth/ConfirmablePasswordController.php` | 31 | `throw ValidationException::withMessages(['password' => __('auth.password')]);` | Failed re-confirmation of password. |
| `app/Http/Controllers/ProfileController.php` | 45 | `$request->validateWithBag('userDeletion', [...])` | Validates the user's current password before account deletion; errors live in the `userDeletion` bag and are redisplayed by Blade `@error('password')` against the bag. |

Validation errors for every other form request (e.g. `App\Http\Requests\Auth\LoginRequest`, `ProfileUpdateRequest`, the booking/parking-lot form requests) automatically use the default error bag, also session-backed.

---

## 5. Cookies set/read by the framework (implicit)

ParkEasy does not call `Cookie::make(...)`, `response()->cookie(...)`, or `$request->cookie(...)` anywhere in `app/`. The only cookies that travel to/from the browser are those added by Laravel's web middleware stack:

| Cookie | Set by | Consumed by |
|---|---|---|
| Session cookie (name from `config/session.php` `cookie`) | `Illuminate\Session\Middleware\StartSession` on every web response | Same middleware on the next request, hydrating `request->session()` |
| `XSRF-TOKEN` (decrypted value mirrored into `X-XSRF-TOKEN`) | `Illuminate\Foundation\Http\Middleware\VerifyCsrfToken` / `AddQueuedCookiesToResponse` | `VerifyCsrfToken` to validate POST/PUT/PATCH/DELETE requests |
| `parkeasy_session` (or whatever `Str::slug(APP_NAME).'-session'` resolves to) | First response after a successful login (when `regenerate()` runs in `AuthenticatedSessionController::store`) | Subsequent requests as the auth identifier |

If you ever need to add a project-specific cookie (e.g. a "remember last filter" preference on the map), the place to wire it up is a controller or middleware under `app/Http/` and the read site in a Blade view or `Request` validation — there is currently no such usage in this codebase.

---

## 6. Tests touching session/cookie behavior

| File | What it covers |
|---|---|
| `tests/Feature/AuthenticationTest.php` | Login → redirect to dashboard; logout → redirect to `/` and session invalidated. |
| `tests/Feature/ProfileTest.php` | Profile update flashes `profile-updated`; account deletion invalidates session and redirects to `/`. |
| `tests/Feature/PasswordConfirmationTest.php` | Confirm-password flow sets `auth.password_confirmed_at` in session; bad password throws `ValidationException`. |

These tests rely on `Illuminate\Testing\TestResponse::assertSessionHas(...)` / `assertRedirect(...)` to assert the behavior summarized in §2 and §4.

---

## 7. Quick reference: how to change session behavior

- **Change cookie name / lifetime / domain / secure flag:** edit `config/session.php` and the matching `SESSION_*` keys in `.env`.
- **Switch from database to file driver:** set `SESSION_DRIVER=file` in `.env` (the `files` driver writes to `storage_path('framework/sessions')` per `config/session.php` line 63).
- **Tighten CSRF:** already enforced by `VerifyCsrfToken` from the `web` group; the framework reads `XSRF-TOKEN` from the encrypted cookie automatically.
- **Force HTTPS-only session cookies in production:** set `SESSION_SECURE_COOKIE=true` in the production `.env`.

---

### File-path index (one-glance)

```
config/session.php
bootstrap/app.php
routes/auth.php

app/Http/Controllers/Auth/AuthenticatedSessionController.php
app/Http/Controllers/Auth/ConfirmablePasswordController.php
app/Http/Controllers/Auth/PasswordController.php
app/Http/Controllers/Auth/PasswordResetLinkController.php
app/Http/Controllers/Auth/NewPasswordController.php
app/Http/Controllers/Auth/EmailVerificationNotificationController.php
app/Http/Controllers/ProfileController.php

app/Http/Controllers/LotOwner/ParkingLotController.php
app/Http/Controllers/LotOwner/ParkingSpaceController.php
app/Http/Controllers/LotOwner/HoursController.php

app/Http/Controllers/Admin/ParkingLotVerificationController.php

app/Http/Controllers/Driver/BookingController.php
app/Http/Controllers/Driver/ReviewController.php

tests/Feature/AuthenticationTest.php
tests/Feature/ProfileTest.php
tests/Feature/PasswordConfirmationTest.php
```
