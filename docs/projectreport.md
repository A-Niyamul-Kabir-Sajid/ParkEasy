# KHULNA UNIVERSITY OF ENGINEERING & TECHNOLOGY

# PROJECT REPORT

# ParkEasy

### A Smart Parking Lot Discovery & Booking Platform

**Course Title:** Web Programming Laboratory
**Course No:** CSE 3100
**Date of Submission:** 20-07-2026

| Submitted To | Submitted By |
|---|---|
| Kazi Saeed Alam | **Niyamul Kabir Sajid** |
| Assistant Professor, | Roll: 2207068 |
| Dept of CSE, KUET | Section: B1 |
| | Semester: 1st |
| Ehsanul Karim | Year: 3rd |
| Lecturer, | |
| Dept of CSE, KUET | |
| Safiul Islam | |

---

## Introduction

Urban parking is a daily frustration for drivers — circling blocks looking for a spot, uncertain about availability, pricing, or whether a lot is even open. Lot owners, on the other hand, struggle to advertise their spaces and manage bookings efficiently. **ParkEasy** is a full-featured smart parking web platform that solves both sides of the problem: it helps drivers discover, browse, and book verified parking lots in seconds, while giving lot owners a simple dashboard to list their lots, configure individual parking spaces, and monitor booking revenue. An admin layer ensures every public listing is verified before drivers can see it, maintaining trust and safety across the platform.

## Problem Statement

ParkEasy is a modern, responsive, and interactive parking management platform designed to bridge the gap between drivers seeking parking and lot owners offering spaces. The platform provides an all-in-one ecosystem where drivers can search verified parking lots on a live map, view real-time slot availability on a time-grid, book and pay for spots, leave reviews, and manage their booking history. Simultaneously, lot owners can register their lots, define individual parking spaces, track revenues, and manage bookings — all while an admin backend handles lot verification, user management, and platform oversight.

## Technology Stack

| Component | Technology |
|---|---|
| Backend Framework | Laravel 13 (PHP 8.3) |
| Frontend | HTML, CSS, JavaScript, Blade Templates, Tailwind CSS v4 |
| Database | MySQL (via XAMPP) |
| Authentication | Laravel Breeze |
| Authorization | Role-based middleware (Admin, Owner, Driver) |
| Maps & Geolocation | Leaflet.js + OpenStreetMap |
| HTTP Client | Guzzle |
| Local Dev Environment | XAMPP, Composer, Node.js |

## Design

### System Architecture

ParkEasy follows Laravel's Model-View-Controller (MVC) architecture. The platform has three distinct user roles — **Admin**, **Lot Owner**, and **Driver** — each routed through separate, middleware-protected route groups. Eloquent models mediate all database access, Blade templates render the views, and dedicated Service classes encapsulate complex business logic (slot-grid computation, availability checks, revenue calculation). Policies enforce ownership and role-based authorization at the controller level.

### Database Schema

The core tables and their relationships:

- **users** — `user_id` (PK), `name`, `email`, `password`, `role` (admin/owner/driver), `phone`, `status` (active/suspended)
- **parking_lots** — `lot_id` (PK), `owner_id` (FK→users), `name`, `description`, `latitude`, `longitude`, `hourly_rate`, `total_capacity`, `available_spots`, `verification_status` (pending/verified/rejected)
- **parking_spaces** — `space_id` (PK), `lot_id` (FK→parking_lots), `space_number`, `status` (open/maintenance)
- **bookings** — `booking_id` (PK), `user_id` (FK→users), `space_id` (FK→parking_spaces), `booking_date`, `start_time`, `end_time`, `total_fee`, `status` (active/completed/cancelled/pending_payment)
- **reviews** — `review_id` (PK), `booking_id` (FK→bookings, unique), `rating`, `comment`
- **payments** — `payment_id` (PK), `booking_id` (FK→bookings, unique), `amount`, `status` (pending/completed/failed), `payment_method`, `transaction_id`
- **verification_requests** — `request_id` (PK), `lot_id` (FK→parking_lots), `status` (pending/approved/rejected), `rejection_reason`, `requested_by` (FK→users)

---

## Module Implementation

### 1. Project Foundation + Authentication & Profile Module

**STEP 1 — Create the Laravel Project:**

```
composer create-project laravel/laravel parkeasy
```

**STEP 2 — Create the Database:**

Database name: `parkeasy`

**STEP 3 — Configure `.env`:**

Set `DB_DATABASE=parkeasy`, `DB_USERNAME`, `DB_PASSWORD`, and other environment variables.

**STEP 4 — Install Laravel Breeze:**

```
composer require laravel/breeze --dev
php artisan breeze:install blade
npm install
```

**STEP 5 — Database Migrations:**

To create the users table (with role and status columns):

```
php artisan make:migration create_users_table
```

Then run the command:

```
php artisan migrate
```

To link the storage:

```
php artisan storage:link
```

**STEP 6 — Models, Controller, Request, Routes:**

Creating models:

```
php artisan make:model User
```

Controllers:

```
php artisan make:controller ProfileController
```

Request:

```
php artisan make:request ProfileUpdateRequest
```

**STEP 7 — Views:**

```
resources/views/layouts/app.blade.php
resources/views/layouts/guest.blade.php
resources/views/layouts/navigation.blade.php
resources/views/dashboard.blade.php
resources/views/profile/edit.blade.php
resources/views/profile/partials/delete-user-form.blade.php
resources/views/profile/partials/update-profile-information-form.blade.php
resources/views/profile/partials/update-password-form.blade.php
resources/views/auth/login.blade.php
resources/views/auth/register.blade.php
```

**STEP 8 — routes/web.php:**

Here we use group middleware for giving routes to valid users. The `DashboardRedirectController` inspects the authenticated user's role and redirects them to the correct role-specific dashboard (`admin.dashboard`, `owner.dashboard`, or `driver.dashboard`).

---

### 2. Public Welcome Page (Hero Banner, Feature Cards, Map Preview)

This phase builds the public landing page: a hero section with "Find parking without the hassle" headline, three feature cards (For Drivers, For Lot Owners, Verified Listings), an inline map toggle powered by Leaflet.js + OpenStreetMap, and call-to-action buttons for browsing lots or creating an account.

**STEP 1 — Controller:**

```
app/Http/Controllers/Browse/ParkingLotController.php
```

**STEP 2 — routes/web.php:**

We add a route for the welcome page and the public parking-lots browse endpoint:

```
Route::get('/', function () { return view('welcome'); })->name('home');
Route::get('/parking-lots', [ParkingLotController::class, 'index'])->name('parking-lots.browse');
Route::get('/parking-lots/{parking_lot}', [ParkingLotController::class, 'show'])->name('parking-lots.show');
```

**STEP 3 — Views:**

```
resources/views/welcome.blade.php
resources/views/public/parking-lots/index.blade.php
resources/views/public/parking-lots/show.blade.php
resources/views/components/parking-map-toggle.blade.php
resources/views/components/parking-lot-summary.blade.php
resources/views/components/footer.blade.php
```

**Full Welcome Page:**

The welcome page uses a dark-themed layout with a gradient hero section, Font Awesome icons, and Tailwind CSS utility classes. The map container is hidden by default and revealed via the `parking-map-toggle` component. Only **verified** parking lots appear on the public map and browse page.

---

### 3. Role-Based Dashboards (Admin, Owner, Driver)

This phase implements three separate dashboards, each protected by a role-specific middleware. The `DashboardRedirectController` automatically routes users to the correct dashboard based on their `UserRole` enum.

**STEP 1 — Middleware:**

```
app/Http/Middleware/EnsureUserHasRole.php
```

Registered as `role` middleware alias — checks that the authenticated user's role matches the required role (admin, owner, or driver).

**STEP 2 — Enums:**

```
app/Enums/UserRole.php          — Admin, Owner, Driver (with dashboardRouteName() method)
app/Enums/BookingStatus.php     — Active, Completed, Cancelled, PendingPayment
app/Enums/ParkingLotVerificationStatus.php — Pending, Verified, Rejected
app/Enums/ParkingSpaceStatus.php — Open, Maintenance
```

**STEP 3 — Controller:**

```
app/Http/Controllers/DashboardRedirectController.php
app/Http/Controllers/DashboardController.php
```

`DashboardRedirectController::__invoke()` reads `$user->role` and calls `redirect()->route($role->dashboardRouteName())`.

**STEP 4 — routes/web.php:**

```
Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');

Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(...);
Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(...);
Route::middleware('role:driver')->prefix('driver')->name('driver.')->group(...);
```

**STEP 5 — Views:**

```
resources/views/dashboard/admin.blade.php
resources/views/dashboard/owner.blade.php
resources/views/dashboard/driver.blade.php
```

**Workflow:**

User logs in → `DashboardRedirectController` → checks `UserRole` → redirects to `admin.dashboard` / `owner.dashboard` / `driver.dashboard`.

---

### 4. Parking Lot Management (Owner Side)

This phase allows lot owners to create, edit, and delete their parking lots. Each lot has a name, description, GPS coordinates, hourly rate, and total capacity. When a lot is created, its `verification_status` defaults to `pending` — it only becomes publicly visible after admin verification.

**STEP 1 — Migration + Migrate:**

```
php artisan make:migration create_parking_lots_table
php artisan make:migration create_parking_spaces_table
php artisan make:migration create_verification_requests_table
```

**STEP 2 — Model, Policy, and Controllers:**

Creating models:

```
php artisan make:model ParkingLot
php artisan make:model ParkingSpace
php artisan make:model VerificationRequest
```

Controllers:

```
php artisan make:controller LotOwner/ParkingLotController
php artisan make:controller LotOwner/ParkingSpaceController
```

Policy:

```
php artisan make:policy ParkingLotPolicy
```

**STEP 3 — routes/web.php:**

Owner routes are grouped under `middleware('role:owner')->prefix('owner')`:

```
GET    /owner/parking-lots           → index
GET    /owner/parking-lots/create    → create
POST   /owner/parking-lots           → store
GET    /owner/parking-lots/{lot}     → show
GET    /owner/parking-lots/{lot}/edit → edit
PUT    /owner/parking-lots/{lot}     → update
DELETE /owner/parking-lots/{lot}     → destroy
```

**STEP 4 — Views:**

```
resources/views/owner/parking-lots/index.blade.php
resources/views/owner/parking-lots/create.blade.php
resources/views/owner/parking-lots/show.blade.php
resources/views/owner/parking-lots/edit.blade.php
resources/views/owner/parking-lots/partials/form.blade.php
resources/views/owner/parking-lots/partials/delete-modal.blade.php
resources/views/owner/parking-lots/partials/space-form.blade.php
resources/views/owner/parking-lots/partials/space-list.blade.php
resources/views/owner/parking-lots/partials/booking-list.blade.php
```

**Workflow:**

When a lot owner clicks "Add Parking Lot" → routes hand over to `LotOwner\ParkingLotController` → validates input → creates `ParkingLot` with `verification_status = pending` → calls `syncSpaces()` to auto-generate `ParkingSpace` rows matching `total_capacity` → redirects to lot show page.

The `ParkingLot::syncSpaces()` method reconciles the `parking_spaces` rows with `total_capacity` — adding new open spaces when capacity increases, or removing excess spaces when it decreases.

---

### 5. Parking Space Management & Slot Grid

Each parking lot contains individual `ParkingSpace` records (numbered 1, 2, 3…). Spaces can be set to `open` or `maintenance` status. The **Slot Grid** is a visual time-grid that shows 15-minute slots for every space across a chosen date, with each slot colored as `free`, `booked`, or `past`.

**STEP 1 — Service:**

```
app/Services/ParkingLotSlotGridService.php
```

This service generates the full slot grid for a lot on a given date: it queries all active bookings that overlap the date window, maps them onto 15-minute slots per space, and marks past slots as unavailable.

**STEP 2 — Controller:**

```
app/Http/Controllers/Driver/SlotGridController.php
app/Http/Controllers/LotOwner/ParkingSpaceController.php
```

**STEP 3 — routes/web.php:**

```
GET /parking-lots/{lot}/slots  → SlotGridController::show  (public)
GET /driver/parking-lots/{lot}/slots → SlotGridController::show (driver)
```

**STEP 4 — Views:**

The slot grid is rendered as an interactive table with space numbers as rows and time slots as columns. Drivers can click a free slot to start a booking.

**Workflow:**

Driver selects a lot → clicks "View Slots" → `SlotGridController` → `ParkingLotSlotGridService::buildForDate()` → returns grid data (spaces × slots with statuses) → rendered as an interactive time-grid in the browser.

---

### 6. Booking System (Driver Side)

Drivers can book a specific parking space for a time window, view their booking history, pay for bookings, and cancel upcoming ones. The system prevents double-booking via an overlap check on the `bookings_overlap_idx` database index and the `Booking::scopeOverlapping()` query scope.

**STEP 1 — Migration + Migrate:**

```
php artisan make:migration create_bookings_table
```

**STEP 2 — Model, Policy, Requests, and Controllers:**

Creating models:

```
php artisan make:model Booking
```

Controllers:

```
php artisan make:controller Driver/BookingController
php artisan make:controller LotOwner/BookingController
```

Policy:

```
php artisan make:policy BookingPolicy
```

Requests:

```
php artisan make:request StoreBookingRequest
```

**STEP 3 — routes/web.php:**

Driver booking routes under `middleware('role:driver')->prefix('driver')`:

```
GET    /driver/bookings                        → index
GET    /driver/parking-lots/{lot}/book         → create
POST   /driver/parking-lots/{lot}/book         → store
GET    /driver/bookings/{booking}              → show
GET    /driver/bookings/{booking}/pay          → pay
POST   /driver/bookings/{booking}/pay          → confirmPayment
POST   /driver/bookings/{booking}/cancel       → cancel
```

**STEP 4 — Views:**

```
resources/views/driver/bookings/index.blade.php
resources/views/driver/bookings/create.blade.php
resources/views/driver/bookings/show.blade.php
resources/views/driver/bookings/pay.blade.php
resources/views/driver/bookings/unauthorized.blade.php
```

**Workflow:**

Driver clicks "Book" on a lot → selects a space and time window → `DriverBookingController::store()` → validates no overlap via `Booking::scopeOverlapping()` → creates booking with `status = active` and calculates `total_fee` from `hourly_rate × hours` → redirects to booking show page.

**Payment Flow:**

Driver clicks "Pay" → `DriverBookingController::pay()` → shows payment form → driver submits → `confirmPayment()` → creates `Payment` record with `status = completed` and a unique `transaction_id` → booking status updated to `active`.

**Cancellation:**

Driver clicks "Cancel" → `DriverBookingController::cancel()` → checks `Booking::isCancellable()` (must be active/pending_payment and start_time must be in the future) → sets `status = cancelled`.

---

### 7. Payment System

Each booking has an associated `Payment` record (one-to-one). Payments track the amount, method (e.g., bKash, Nagad, Cash), status (pending/completed/failed), and a unique transaction ID.

**STEP 1 — Migration + Migrate:**

```
php artisan make:migration create_payments_table
```

**STEP 2 — Model:**

```
app/Models/Payment.php
```

The `Payment` model has a `belongsTo` relationship to `Booking` via `booking_id`. The `transaction_id` is unique and auto-generated.

**STEP 3 — Controller:**

Payment creation and confirmation are handled within `DriverBookingController::confirmPayment()`.

---

### 8. Review System

After completing a booking, drivers can leave a rating (1–5 stars) and an optional comment. Each booking can have at most one review (enforced by the `unique` constraint on `booking_id` in the reviews table). Reviews are displayed on the public lot detail page with AJAX "load more" pagination.

**STEP 1 — Migration + Migrate:**

```
php artisan make:migration create_reviews_table
```

**STEP 2 — Model, Policy, and Controller:**

Creating models:

```
php artisan make:model Review
```

Controllers:

```
php artisan make:controller Driver/ReviewController
```

Policy:

```
php artisan make:policy ReviewPolicy
```

**STEP 3 — routes/web.php:**

```
GET  /parking-lots/{lot}/reviews          → ReviewController::index  (public, AJAX)
GET  /driver/parking-lots/{lot}/review    → ReviewController::create
POST /driver/parking-lots/{lot}/review    → ReviewController::store
```

**STEP 4 — Views:**

```
resources/views/driver/reviews/create.blade.php
```

Reviews are rendered inline on the public lot show page with a "Load More" button that fetches additional reviews via AJAX.

**Workflow:**

Driver completes a booking → clicks "Leave Review" → `DriverReviewController::create()` → shows rating form → submits → `store()` → validates (rating 1–5, one review per booking) → creates `Review` linked to `booking_id` → redirects back to lot page.

The `ParkingLot` model provides `averageRating()` and `reviewCount()` methods that compute aggregate stats via the `hasManyThrough` relationship through bookings.

---

### 9. Interactive Map (Leaflet.js + OpenStreetMap)

Drivers can browse all verified parking lots on an interactive map. Each lot is shown as a marker at its GPS coordinates. Clicking a marker shows a popup with the lot name, hourly rate, available spots, and a link to the detail page.

**STEP 1 — Controller:**

```
app/Http/Controllers/Driver/MapController.php
```

**STEP 2 — routes/web.php:**

```
GET /driver/map                    → MapController::index   (driver dashboard map)
GET /parking-lots-map/data         → MapController::data    (public JSON endpoint)
```

**STEP 3 — Views:**

```
resources/views/driver/map.blade.php
```

The map uses Leaflet.js with OpenStreetMap tiles. Lot markers are populated via a JSON endpoint that returns all verified lots with their coordinates, names, rates, and availability. The welcome page also has an inline map toggle component.

**Workflow:**

Driver clicks "Map" on dashboard → `MapController::index()` → renders map view → JavaScript fetches `/parking-lots-map/data` → places markers for each verified lot → driver clicks a marker → popup shows lot summary → clicks "View Details" → navigates to lot show page.

---

### 10. Admin Verification System

Every parking lot created by an owner starts with `verification_status = pending`. Only admins can approve or reject lots. Rejected lots include a reason. Once verified, the lot becomes visible on the public browse page and map.

**STEP 1 — Controller:**

```
app/Http/Controllers/Admin/ParkingLotVerificationController.php
```

**STEP 2 — routes/web.php:**

Admin verification routes under `middleware('role:admin')->prefix('admin')`:

```
GET  /admin/verification                        → index
POST /admin/verification/{lot}/approve          → approve
POST /admin/verification/{lot}/reject           → reject
```

**STEP 3 — Views:**

```
resources/views/admin/verification/index.blade.php
```

**Workflow:**

Owner creates a lot → `verification_status = pending` → lot is hidden from public pages → Admin opens Verification page → sees pending lots → clicks "Approve" → `ParkingLotVerificationController::approve()` → sets `verification_status = verified` → lot now appears on public browse/map → OR clicks "Reject" → provides rejection reason → sets `verification_status = rejected` → owner sees rejection reason on their lot show page.

---

### 11. Admin Dashboard & User Management

The admin dashboard provides an overview of the platform: total users, total lots, pending verifications, and recent activity. Admins can also manage user accounts (view, suspend, reactivate).

**STEP 1 — Migration:**

The `users` table includes a `status` column (`active`/`suspended`) that powers the suspend/reactivate feature.

**STEP 2 — Controller:**

```
app/Http/Controllers/Admin/DashboardController.php
```

**STEP 3 — Views:**

```
resources/views/dashboard/admin.blade.php
```

The admin dashboard shows platform statistics, pending verification requests, and quick links to all management sections.

---

### 12. Owner Revenue & Booking Management

Lot owners can view all bookings for their lots, see revenue breakdowns, and inspect individual parking spaces. The `OwnerRevenueService` calculates total and per-lot revenue.

**STEP 1 — Service:**

```
app/Services/OwnerRevenueService.php
app/Services/ParkingLotAvailabilityService.php
```

**STEP 2 — Controller:**

```
app/Http/Controllers/LotOwner/BookingController.php
app/Http/Controllers/LotOwner/ParkingSpaceController.php
```

**STEP 3 — routes/web.php:**

```
GET /owner/parking-lots/{lot}/bookings                    → bookings index
GET /owner/parking-lots/{lot}/spaces/{space}/bookings     → space bookings
GET /owner/parking-lots/{lot}/spaces/{space}/edit         → edit space
PUT /owner/parking-lots/{lot}/spaces/{space}              → update space
DELETE /owner/parking-lots/{lot}/spaces/{space}           → delete space
```

**STEP 4 — Views:**

Booking and space management views are embedded within the owner parking-lots show page using partials:

```
resources/views/owner/parking-lots/partials/booking-list.blade.php
resources/views/owner/parking-lots/partials/space-list.blade.php
resources/views/owner/parking-lots/partials/space-form.blade.php
```

**Workflow:**

Owner opens a lot → sees space list with statuses → can toggle a space to `maintenance` → sees booking list with driver names, time windows, fees, and statuses → revenue summary computed by `OwnerRevenueService`.

---

### 13. Public Parking Lot Browse & Detail

Unauthenticated visitors and drivers can browse all verified parking lots, search by name, view lot details (description, hourly rate, available spots, average rating, reviews), and see the slot grid — all without logging in. Booking requires authentication.

**STEP 1 — Controller:**

```
app/Http/Controllers/Browse/ParkingLotController.php
```

**STEP 2 — routes/web.php:**

```
GET /parking-lots           → index  (public browse)
GET /parking-lots/{lot}     → show   (public detail)
GET /parking-lots/{lot}/reviews  → reviews (AJAX)
GET /parking-lots/{lot}/slots    → slots (public slot grid)
```

These routes are placed **outside** the `auth` middleware so anyone can browse.

**STEP 3 — Views:**

```
resources/views/public/parking-lots/index.blade.php
resources/views/public/parking-lots/show.blade.php
```

The browse page shows a card grid of verified lots with name, rate, available spots, and average rating. The detail page shows full information, the slot grid, and reviews with a "Load More" AJAX button.

---

## Complete Route Map Summary

| Method | URI | Controller | Description |
|---|---|---|---|
| GET | `/` | Closure | Welcome page |
| GET | `/parking-lots` | Browse\ParkingLotController@index | Public browse |
| GET | `/parking-lots/{lot}` | Browse\ParkingLotController@show | Public lot detail |
| GET | `/parking-lots/{lot}/reviews` | Driver\ReviewController@index | AJAX reviews |
| GET | `/parking-lots/{lot}/slots` | Driver\SlotGridController@show | Public slot grid |
| GET | `/parking-lots-map/data` | Driver\MapController@data | Map JSON data |
| GET | `/dashboard` | DashboardRedirectController | Role-based redirect |
| GET | `/admin/dashboard` | DashboardController@admin | Admin dashboard |
| GET | `/admin/verification` | Admin\ParkingLotVerificationController@index | Pending lots |
| POST | `/admin/verification/{lot}/approve` | Admin\ParkingLotVerificationController@approve | Approve lot |
| POST | `/admin/verification/{lot}/reject` | Admin\ParkingLotVerificationController@reject | Reject lot |
| GET | `/owner/dashboard` | DashboardController@owner | Owner dashboard |
| CRUD | `/owner/parking-lots/*` | LotOwner\ParkingLotController | Lot management |
| GET | `/owner/parking-lots/{lot}/bookings` | LotOwner\BookingController@index | Lot bookings |
| CRUD | `/owner/parking-lots/{lot}/spaces/*` | LotOwner\ParkingSpaceController | Space management |
| GET | `/driver/dashboard` | DashboardController@driver | Driver dashboard |
| GET | `/driver/map` | Driver\MapController@index | Interactive map |
| GET/POST | `/driver/bookings/*` | Driver\BookingController | Booking CRUD |
| GET/POST | `/driver/parking-lots/{lot}/review` | Driver\ReviewController | Leave review |

---

## Key Architectural Decisions

1. **Role-based middleware** — Three separate middleware-protected route groups (`role:admin`, `role:owner`, `role:driver`) ensure clean separation of concerns and prevent unauthorized access.

2. **Enum-driven state** — All status fields (`UserRole`, `BookingStatus`, `ParkingLotVerificationStatus`, `ParkingSpaceStatus`) use PHP 8.3 backed Enums, providing type safety and eliminating magic strings.

3. **Service classes for complex logic** — `ParkingLotSlotGridService`, `OwnerRevenueService`, and `ParkingLotAvailabilityService` encapsulate business logic that would otherwise bloat controllers.

4. **Policy-based authorization** — `BookingPolicy`, `ParkingLotPolicy`, and `ReviewPolicy` enforce ownership rules (e.g., only the booking's driver can cancel; only the lot's owner can edit spaces).

5. **Auto-synced parking spaces** — `ParkingLot::syncSpaces()` automatically reconciles `parking_spaces` rows when `total_capacity` changes, ensuring the space count always matches the declared capacity.

6. **Overlap-safe bookings** — A composite database index `bookings_overlap_idx` on `(space_id, start_time, end_time, status)` combined with the `scopeOverlapping()` query scope prevents double-booking at both the application and database level.

7. **One review per booking** — The `unique` constraint on `reviews.booking_id` ensures a driver can review each booking exactly once, maintaining data integrity.

---

## Discussion

ParkEasy addresses a critical urban challenge: the inefficiency and frustration of finding parking in congested areas. By serving as a two-sided marketplace connecting drivers with lot owners, the platform eliminates the information asymmetry that makes parking difficult. Drivers gain real-time visibility into lot availability, pricing, and quality (via reviews), while lot owners get a digital storefront and booking management system that replaces manual processes. The admin verification layer ensures platform trust — only vetted lots appear publicly, protecting drivers from fraudulent or unsafe listings. The slot-grid system provides granular, time-based availability that goes beyond simple "X spots available" counts, enabling precise booking windows. The role-based architecture cleanly separates the three user experiences while sharing a common data model, making the platform maintainable and extensible.

## Conclusion

ParkEasy stands out as a practical, responsive blueprint for modern digital parking management. By balancing a user-centric, interactive frontend for drivers with a powerful management dashboard for lot owners and a verification-driven admin backend, it establishes a sustainable loop of trusted parking discovery and booking. The platform's use of Laravel's ecosystem — Eloquent ORM, Blade templates, Breeze authentication, middleware authorization, and policies — ensures security, maintainability, and scalability. Ultimately, ParkEasy serves as more than just a parking directory — it is a complete parking ecosystem that transforms the way drivers find spots and lot owners fill them.

---

**GitHub Repository:** https://github.com/A-Niyamul-Kabir-Sajid/ParkEasy
