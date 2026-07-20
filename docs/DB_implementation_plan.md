# Implementation Plan - Database Redesign for ParkEase

We are replacing the existing database schema of **ParkEasy** with a normalized, Oracle-compatible architecture that represents the core entities and constraints in Third Normal Form (3NF).

---

## 1. Schema Analysis & Target Comparison

### Limitations of the Existing Schema:
* **Transitive/Composite Dependencies (Violation of 3NF)**:
  * `bookings` links to `parking_lot_id` and `space_index` as separate logical entities, rather than a direct reference to a `parking_spaces` primary key.
  * `reviews` stores both `driver_id` and `parking_lot_id` directly. This creates a transitive redundancy because a review is written for a specific booking (which already implicitly links to a driver and parking lot).
* **Redundant Lookup Tables**:
  * Tables like `user_roles`, `lot_verification_statuses`, and `booking_statuses` are handled as tinyint lookup dependencies, which adds joins and complicates Oracle migration compatibility.
* **Redundant Configuration Columns**:
  * `parking_lots` contains default configuration attributes (`default_space_size`, `default_open_time`, etc.) and operating hours overrides in a separate `parking_lot_hours` table which are removed in the target core design.

### Changes Summary (Table Categories):
* **Tables to Keep (Infrastructure)**: `sessions`, `failed_jobs`, `job_batches`, `jobs`, `password_reset_tokens`, `cache`, `cache_locks`.
* **Tables to Modify**: `users` (rename PK `id` to `user_id`, add `status` column, migrate roles to standard field values).
* **Tables to Remove**: `user_roles`, `lot_verification_statuses`, `booking_statuses`, `parking_lot_hours`.
* **Tables to Restructure & Rename**:
  * `parking_lots` &rarr; `PARKING_LOTS` (Rename PK `id` to `lot_id`, drop default config columns).
  * `parking_spaces` &rarr; `PARKING_SPACES` (Rename PK `id` to `space_id`, rename FK `parking_lot_id` to `lot_id`, rename column `space_index` to `space_number`, drop `size` column).
  * `bookings` &rarr; `BOOKINGS` (Rename PK `id` to `booking_id`, map FKs to `user_id` and `space_id` directly, add `booking_date` and `total_fee` columns).
  * `reviews` &rarr; `REVIEWS` (Rename PK `id` to `review_id`, remove direct `driver_id` and `parking_lot_id` columns, and map directly 1:1 to `booking_id`).
* **New Tables to Create**:
  * `verification_requests` &rarr; Tracks historical verification approvals and rejections.
  * `payments` (Optional) &rarr; Establishes a 1:1 relationship with `BOOKINGS`.

---

## 2. Relational Schema & 3NF Normalization Analysis

### Third Normal Form (3NF) Compliance:
1. **`PARKING_SPACES`**: Stores space details. Each space is uniquely identified by `space_id`. All columns depend solely on `space_id`.
2. **`BOOKINGS`**: Instead of composite keys, it references a single `space_id`.
   * **Normalization Rule**: By removing `parking_lot_id` from `bookings`, we eliminate the transitive dependency `booking_id` &rarr; `space_id` &rarr; `lot_id`.
3. **`REVIEWS`**:
   * **Normalization Rule**: Reviews are associated strictly with a `booking_id`. Since a booking contains the driver (`user_id`) and the parking spot (`space_id` &rarr; `lot_id`), we look up driver and lot transitively. This eliminates update anomalies and redundancy on the `REVIEWS` table.

---

## 3. Database Schema Specification

### Relational Schema Definitions (Oracle and MySQL Compatible)

#### `users`
* `user_id`: BIGINT / NUMBER (PK, Auto-increment)
* `name`: VARCHAR(255) (Not Null)
* `email`: VARCHAR(255) (Not Null, Unique)
* `password`: VARCHAR(255) (Not Null)
* `role`: VARCHAR(16) (Not Null) -- admin, owner, driver
* `phone`: VARCHAR(32) (Null)
* `status`: VARCHAR(16) (Not Null, Default: 'active')
* `created_at`, `updated_at`: TIMESTAMP

#### `parking_lots`
* `lot_id`: BIGINT / NUMBER (PK, Auto-increment)
* `owner_id`: BIGINT / NUMBER (FK -> `users.user_id`, ON DELETE CASCADE)
* `name`: VARCHAR(255) (Not Null)
* `description`: VARCHAR(4000) / TEXT (Null)
* `latitude`: DECIMAL(10,7) (Not Null)
* `longitude`: DECIMAL(10,7) (Not Null)
* `hourly_rate`: DECIMAL(8,2) (Not Null)
* `total_capacity`: INTEGER (Not Null)
* `available_spots`: INTEGER (Not Null)
* `verification_status`: VARCHAR(16) (Not Null, Default: 'pending')
* `created_at`, `updated_at`: TIMESTAMP

#### `parking_spaces`
* `space_id`: BIGINT / NUMBER (PK, Auto-increment)
* `lot_id`: BIGINT / NUMBER (FK -> `parking_lots.lot_id`, ON DELETE CASCADE)
* `space_number`: INTEGER (Not Null)
* `status`: VARCHAR(16) (Not Null, Default: 'open') -- open, maintenance
* `created_at`, `updated_at`: TIMESTAMP
* *Constraint*: UNIQUE(`lot_id`, `space_number`)

#### `verification_requests`
* `request_id`: BIGINT / NUMBER (PK, Auto-increment)
* `lot_id`: BIGINT / NUMBER (FK -> `parking_lots.lot_id`, ON DELETE CASCADE)
* `status`: VARCHAR(16) (Not Null, Default: 'pending') -- pending, approved, rejected
* `rejection_reason`: VARCHAR(4000) / TEXT (Null)
* `requested_by`: BIGINT / NUMBER (FK -> `users.user_id`, ON DELETE SET NULL)
* `created_at`, `updated_at`: TIMESTAMP

#### `bookings`
* `booking_id`: BIGINT / NUMBER (PK, Auto-increment)
* `user_id`: BIGINT / NUMBER (FK -> `users.user_id`, ON DELETE CASCADE)
* `space_id`: BIGINT / NUMBER (FK -> `parking_spaces.space_id`, ON DELETE CASCADE)
* `booking_date`: DATE (Not Null)
* `start_time`: TIMESTAMP / DATETIME (Not Null)
* `end_time`: TIMESTAMP / DATETIME (Not Null)
* `total_fee`: DECIMAL(8,2) (Not Null)
* `status`: VARCHAR(16) (Not Null, Default: 'active') -- active, completed, cancelled
* `created_at`, `updated_at`: TIMESTAMP

#### `reviews`
* `review_id`: BIGINT / NUMBER (PK, Auto-increment)
* `booking_id`: BIGINT / NUMBER (FK -> `bookings.booking_id`, ON DELETE CASCADE, Unique)
* `rating`: INTEGER (Not Null) -- Constraint: 1 to 5
* `comment`: VARCHAR(4000) / TEXT (Null)
* `created_at`, `updated_at`: TIMESTAMP

#### `payments`
* `payment_id`: BIGINT / NUMBER (PK, Auto-increment)
* `booking_id`: BIGINT / NUMBER (FK -> `bookings.booking_id`, ON DELETE CASCADE, Unique)
* `amount`: DECIMAL(8,2) (Not Null)
* `status`: VARCHAR(16) (Not Null, Default: 'pending') -- pending, completed, failed
* `payment_method`: VARCHAR(32) (Not Null)
* `transaction_id`: VARCHAR(255) (Not Null, Unique)
* `created_at`, `updated_at`: TIMESTAMP

---

## 4. Final ER Diagram (Mermaid)

```mermaid
erDiagram
    USERS {
        bigint user_id PK
        varchar name
        varchar email UK
        varchar password
        varchar role
        varchar phone
        varchar status
        timestamp created_at
        timestamp updated_at
    }
    PARKING_LOTS {
        bigint lot_id PK
        bigint owner_id FK
        varchar name
        text description
        decimal latitude
        decimal longitude
        decimal hourly_rate
        int total_capacity
        int available_spots
        varchar verification_status
        timestamp created_at
        timestamp updated_at
    }
    PARKING_SPACES {
        bigint space_id PK
        bigint lot_id FK
        int space_number
        varchar status
        timestamp created_at
        timestamp updated_at
    }
    VERIFICATION_REQUESTS {
        bigint request_id PK
        bigint lot_id FK
        varchar status
        text rejection_reason
        bigint requested_by FK
        timestamp created_at
        timestamp updated_at
    }
    BOOKINGS {
        bigint booking_id PK
        bigint user_id FK
        bigint space_id FK
        date booking_date
        datetime start_time
        datetime end_time
        decimal total_fee
        varchar status
        timestamp created_at
        timestamp updated_at
    }
    REVIEWS {
        bigint review_id PK
        bigint booking_id FK
        int rating
        text comment
        timestamp created_at
        timestamp updated_at
    }
    PAYMENTS {
        bigint payment_id PK
        bigint booking_id FK
        decimal amount
        varchar status
        varchar payment_method
        varchar transaction_id UK
        timestamp created_at
        timestamp updated_at
    }

    USERS ||--o{ PARKING_LOTS : "lists"
    USERS ||--o{ BOOKINGS : "makes"
    USERS ||--o{ VERIFICATION_REQUESTS : "submits"
    PARKING_LOTS ||--o{ PARKING_SPACES : "contains"
    PARKING_LOTS ||--o{ VERIFICATION_REQUESTS : "verifies"
    PARKING_SPACES ||--o{ BOOKINGS : "reserved_by"
    BOOKINGS ||--o| REVIEWS : "evaluated_by"
    BOOKINGS ||--o| PAYMENTS : "paid_by"
```

---

## 5. Foreign Key Constraints

| Source Table | Source Column | Target Table | Target Column | On Delete Action |
|---|---|---|---|---|
| `PARKING_LOTS` | `owner_id` | `USERS` | `user_id` | `CASCADE` |
| `PARKING_SPACES` | `lot_id` | `PARKING_LOTS` | `lot_id` | `CASCADE` |
| `VERIFICATION_REQUESTS` | `lot_id` | `PARKING_LOTS` | `lot_id` | `CASCADE` |
| `VERIFICATION_REQUESTS` | `requested_by` | `USERS` | `user_id` | `SET NULL` |
| `BOOKINGS` | `user_id` | `USERS` | `user_id` | `CASCADE` |
| `BOOKINGS` | `space_id` | `PARKING_SPACES` | `space_id` | `CASCADE` |
| `REVIEWS` | `booking_id` | `BOOKINGS` | `booking_id` | `CASCADE` |
| `PAYMENTS` | `booking_id` | `BOOKINGS` | `booking_id` | `CASCADE` |

---

## 6. Recommended Database Indexes

1. **Overlapping Booking Check**:
   * Compound index on `BOOKINGS`: `(space_id, start_time, end_time, status)`. Crucial for checking availability when booking slots.
2. **Space Lookup**:
   * Unique composite index on `PARKING_SPACES`: `(lot_id, space_number)`. Ensures space numbers are unique inside a single parking lot.
3. **User Search / Auth**:
   * Unique index on `USERS`: `(email)`.
4. **Lot Owner Association**:
   * Index on `PARKING_LOTS`: `(owner_id)`.
5. **Transitive Relations & Joins**:
   * Index on `BOOKINGS`: `(user_id)`.
   * Unique index on `REVIEWS`: `(booking_id)`.
   * Unique index on `PAYMENTS`: `(booking_id)`.
   * Index on `VERIFICATION_REQUESTS`: `(lot_id)`.

---

## 7. Migration Strategy

Since clearing existing data is not an issue, we will follow a **Fresh Migration Strategy**:
1. Move the old migrations to a temporary backup subdirectory (or delete them).
2. Create clean, structured Laravel migration files containing our target normalized structures.
3. Run `php artisan migrate:fresh` to create the new tables cleanly.

---

## 8. Laravel Eloquent Relationships Specification

Once approved, the Eloquent relations in the models will be configured as follows:

### `User` Model
```php
public function parkingLots(): HasMany
{
    return $this->hasMany(ParkingLot::class, 'owner_id', 'user_id');
}

public function bookings(): HasMany
{
    return $this->hasMany(Booking::class, 'user_id', 'user_id');
}

public function reviews(): HasManyThrough
{
    return $this->hasManyThrough(Review::class, Booking::class, 'user_id', 'booking_id', 'user_id', 'booking_id');
}

public function verificationRequests(): HasMany
{
    return $this->hasMany(VerificationRequest::class, 'requested_by', 'user_id');
}
```

### `ParkingLot` Model
```php
public function owner(): BelongsTo
{
    return $this->belongsTo(User::class, 'owner_id', 'user_id');
}

public function spaces(): HasMany
{
    return $this->hasMany(ParkingSpace::class, 'lot_id', 'lot_id');
}

public function bookings(): HasManyThrough
{
    return $this->hasManyThrough(Booking::class, ParkingSpace::class, 'lot_id', 'space_id', 'lot_id', 'space_id');
}

public function reviews(): HasManyThrough
{
    // Resolves reviews transitively via bookings on spaces of this lot
    return $this->hasManyThrough(Review::class, Booking::class, 'space_id', 'booking_id', 'lot_id', 'booking_id')
                ->join('parking_spaces', 'parking_spaces.space_id', '=', 'bookings.space_id')
                ->where('parking_spaces.lot_id', $this->lot_id);
}

public function verificationRequests(): HasMany
{
    return $this->hasMany(VerificationRequest::class, 'lot_id', 'lot_id');
}
```

### `ParkingSpace` Model
```php
public function lot(): BelongsTo
{
    return $this->belongsTo(ParkingLot::class, 'lot_id', 'lot_id');
}

public function bookings(): HasMany
{
    return $this->hasMany(Booking::class, 'space_id', 'space_id');
}
```

### `VerificationRequest` Model
```php
public function lot(): BelongsTo
{
    return $this->belongsTo(ParkingLot::class, 'lot_id', 'lot_id');
}

public function requester(): BelongsTo
{
    return $this->belongsTo(User::class, 'requested_by', 'user_id');
}
```

### `Booking` Model
```php
public function user(): BelongsTo
{
    return $this->belongsTo(User::class, 'user_id', 'user_id');
}

public function space(): BelongsTo
{
    return $this->belongsTo(ParkingSpace::class, 'space_id', 'space_id');
}

public function review(): HasOne
{
    return $this->hasOne(Review::class, 'booking_id', 'booking_id');
}

public function payment(): HasOne
{
    return $this->hasOne(Payment::class, 'booking_id', 'booking_id');
}
```

### `Review` Model
```php
public function booking(): BelongsTo
{
    return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
}
```

### `Payment` Model
```php
public function booking(): BelongsTo
{
    return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
}
```

---

## 9. Verification Plan

### Automated Tests
- Run database migrations: `php artisan migrate:fresh` to verify standard schema building.
- Execute unit and feature tests: `php artisan test`. (Since database schemas change, code will be updated to align model queries with the new columns after approval).

### Oracle Compatibility Check
- Confirm that database types map cleanly to Oracle standards without relying on MySQL specific modifiers (like unsigned integers inside raw index declarations).
