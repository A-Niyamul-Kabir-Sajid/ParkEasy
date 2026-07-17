# PL/SQL Calling Flow

> How an HTTP request becomes a PL/SQL procedure call — and back again.

This document describes the **Option A** architecture for ParkEasy: every mutating
database operation flows through a stored PL/SQL procedure. Eloquent remains for
**reads only**. The bridge between Laravel and Oracle is a small `PlsqlCaller`
seam (interface + 2 implementations) so the rest of the app never sees raw
`DB::statement` or bind parameters.

---

## 1. Goals & non-goals

| Goal | Non-goal |
|---|---|
| Every `INSERT` / `UPDATE` / `DELETE` runs inside a PL/SQL procedure | Replacing reads — `SELECT`s still go through Eloquent / Query Builder |
| Business rules (capacity check, status transitions, ownership) live in **one** place (the procedure) | Re-implementing those rules in PHP controllers / form requests |
| Domain enum labels (`pending`, `verified`, `active`, …) stay readable in SQL while columns stay `NUMBER(3)` | Storing string statuses on disk |
| Laravel can swap to a fake `PlsqlCaller` in tests | Mocking Oracle in CI |

---

## 2. The pieces

```
HTTP request
   │
   ▼
Route             (routes/web.php)
   │
   ▼
FormRequest       (app/Http/Requests/*)
   │  ── validates input → throws 422
   ▼
Controller        (app/Http/Controllers/*)
   │  ── calls PlsqlCallerContract->execute(...)
   ▼
PlsqlCaller       (interface, app/Services/Plsql/PlsqlCallerContract.php)
   │
   ├─ prod: OraclePlsqlCaller     (DB::connection()->getPdo()->prepare + bindParam)
   └─ test: EloquentPlsqlCaller   (uses Eloquent models in-process)
   │
   ▼
Oracle 11g / 19c  (database/plsql/*.sql)
   │
   ▼
typed exception   (PlsqlValidation | PlsqlNotFound | PlsqlConflict | PlsqlForbidden)
   │
   ▼
JSON / redirect   (controller catches → back()->withErrors / 422 / 403 / 409)
```

### 2.1 The PL/SQL files

| File | Purpose |
|---|---|
| `database/plsql/00_helpers.sql` | `plsql_enums` package — VARCHAR2 ↔ NUMBER mapping for `role`, `verification_status`, `booking_status`. **Single source of truth** for enum numbers. |
| `database/plsql/01_triggers.sql` | BEFORE INSERT/UPDATE triggers: assign surrogate keys, refresh `updated_at`, enforce `available_spots ≤ total_capacity`, `rejection_reason` invariant. |
| `database/plsql/02_functions.sql` | Pure read-side helpers (`get_avg_rating`, `get_review_count`, `get_parking_lot_status`). Read paths still call these from PHP. |
| `database/plsql/03_procedures.sql` | All mutating operations. **10 procedures** that own every `INSERT` / `UPDATE` / `DELETE`. |
| `database/plsql/04_views.sql` | Aggregating views (`lots_with_rating`, `v_owner_daily_revenue`). Read-only, used by Eloquent through sub-selects. |
| `database/plsql/05_grants.sql` | Grants to `PARKEASY` schema if needed. |

Install: `php artisan plsql:install --no-interaction`. The artisan command parses each file, splits on `;`, runs each statement, and reports `PROCEDURE=10 / TRIGGER=17 / FUNCTION=5 / VIEW=3` counts.

### 2.2 Enum numeric codes

| Domain | Label | Code |
|---|---|---|
| `UserRole` | `admin` | `10` |
| `UserRole` | `owner` | `20` |
| `UserRole` | `driver` | `30` |
| `ParkingLotVerificationStatus` | `pending` | `10` |
| `ParkingLotVerificationStatus` | `verified` | `20` |
| `ParkingLotVerificationStatus` | `rejected` | `30` |
| `BookingStatus` | `active` | `10` |
| `BookingStatus` | `cancelled` | `20` |
| `BookingStatus` | `completed` | `30` |

PHP never sends the **label** to a procedure; it sends the **code**, and the
procedure wraps `plsql_enums.*_to_code('active')` so the SQL itself stays
readable. (See `database/plsql/03_procedures.sql` for examples.)

### 2.3 The PlsqlCaller seam

```php
// app/Services/Plsql/PlsqlCallerContract.php
interface PlsqlCallerContract
{
    /** @param array<string, mixed> $params  e.g. ['p_driver_id' => 1, ':o_id' => &$outId] */
    public function execute(string $procedure, array $params): array;

    /** Returns the value of a single OUT bind. */
    public function executeReturningOne(string $procedure, array $params): mixed;
}
```

The **production** implementation (`OraclePlsqlCaller`) does:

1. Build the SQL: `BEGIN <proc>(<bind list>); END;`
2. `$pdo = DB::connection()->getPdo();`
3. For every param starting with `:o_` (i.e. `OUT`), `bindParam(..., $var, PDO::PARAM_INT | PDO::PARAM_INPUT_OUTPUT, 38)`.
4. For every other param, `bindValue(..., $val, $type)`.
5. `$pdo->prepare($sql)->execute();`
6. If Oracle raises `OCIException`, peek at `errorInfo[1]` (the ORA code) and
   throw the matching typed exception.

The **test** implementation (`EloquentPlsqlCaller`) routes calls to the
existing Eloquent methods. That way the test suite runs without Oracle; the
**separate** `OracleProcedureBehaviorTest` runs against a real Oracle container
(via `tests/manual_oci_probe.php`) to verify procedure semantics.

---

## 3. Worked example: `POST /driver/parking-lots/{lot}/book`

Route (`routes/web.php`):

```php
Route::post('/parking-lots/{parking_lot}/book', [DriverBookingController::class, 'store'])
    ->name('bookings.store');
```

Controller (`app/Http/Controllers/Driver/BookingController.php`):

```php
public function store(StoreBookingRequest $request, ParkingLot $parkingLot, PlsqlCallerContract $plsql): RedirectResponse
{
    try {
        $bookingId = $plsql->executeReturningOne('create_booking', [
            'p_driver_id' => $request->user()->id,
            'p_lot_id'    => $parkingLot->id,
            'p_start'     => $request->string('start_time')->toDateTimeString(),
            'p_hours'     => (int) $request->input('hours'),
            ':o_id'       => &$outId,   // OUT bind, scalar returned
        ]);
    } catch (PlsqlConflict $e) {                 // -20071 lot not bookable / -20072 no spots
        return back()->withErrors(['hours' => $e->getMessage()])->withInput();
    } catch (PlsqlValidation $e) {                // -20060 hours out of range, etc.
        return back()->withErrors(['hours' => $e->getMessage()])->withInput();
    }

    return redirect()->route('driver.bookings.show', $outId);
}
```

Form request (`app/Http/Requests/StoreBookingRequest.php`) handles Laravel-side
validation only (presence, integer ranges, `start_time` after now). Domain
checks — capacity, status, ownership — live **only** in the procedure.

`StoreBookingRequest` validates `hours ∈ [1, 24]` and `start_time` is in the
future. The procedure does the rest:

```sql
-- database/plsql/03_procedures.sql, create_booking(p_driver_id, p_lot_id, p_start_time, p_hours, o_booking_id)
PROCEDURE create_booking (...) IS
BEGIN
    -- verify lot is bookable
    SELECT available_spots INTO v_avail
      FROM parking_lots
     WHERE id = p_lot_id
       AND verification_status = plsql_enums.verification_to_code('verified');
    IF v_avail IS NULL THEN
        RAISE_APPLICATION_ERROR(-20071, 'Parking lot is not bookable.');
    END IF;
    IF v_avail <= 0 THEN
        RAISE_APPLICATION_ERROR(-20072, 'No spots are currently available.');
    END IF;

    -- capacity invariants from StoreBookingRequest
    IF p_hours NOT BETWEEN 1 AND 24 THEN
        RAISE_APPLICATION_ERROR(-20060, 'Hours must be between 1 and 24.');
    END IF;
    IF p_start_time <= SYSTIMESTAMP THEN
        RAISE_APPLICATION_ERROR(-20061, 'start_time must be in the future.');
    END IF;

    INSERT INTO bookings (driver_id, parking_lot_id, start_time, end_time, status)
    VALUES (p_driver_id, p_lot_id, p_start_time,
            p_start_time + NUMTODSINTERVAL(p_hours, 'HOUR'),
            plsql_enums.booking_to_code('active'))
    RETURNING id INTO o_booking_id;

    UPDATE parking_lots SET available_spots = available_spots - 1 WHERE id = p_lot_id;

    COMMIT;
EXCEPTION
    WHEN OTHERS THEN ROLLBACK; RAISE;
END;
```

### 3.1 What happens at each layer

```
1. POST /driver/parking-lots/42/book           ── browser
2. Route matches driver.bookings.store          ── routes/web.php
3. Middleware: auth, role:driver                ── bootstrap/app.php
4. StoreBookingRequest validates 422-able fields
5. DriverBookingController@store()
   └── PlsqlCallerContract->executeReturningOne('create_booking', [...])
       └── OraclePlsqlCaller
           ├── buildSQL():  BEGIN create_booking(:p_driver_id, :p_lot_id, :p_start_time, :p_hours, :o_id); END;
           ├── bindValue for IN params
           ├── bindParam(..., INPUT_OUTPUT) for :o_id
           └── $stmt->execute()
               └── Oracle
                   ├── TRG_BOOKINGS_BI  assigns :NEW.id, sets created_at
                   ├── capacity checks, time-window checks (RAISE_APPLICATION_ERROR on violation)
                   ├── INSERT INTO bookings …  RETURNING id INTO o_id;
                   ├── UPDATE parking_lots SET available_spots = available_spots - 1
                   └── COMMIT
               └── OCIException?  ──▶ OraclePlsqlCaller translates to typed exception
   └── catch (PlsqlConflict)  ──▶ back()->withErrors
   └── catch (PlsqlValidation) ──▶ back()->withErrors
   └── success  ──▶ redirect driver.bookings.show with flash
```

### 3.2 ORA → exception translation table

| ORA code | Procedure source | Typed exception | HTTP effect |
|---|---|---|---|
| `-20010` | `register_user` invalid role | `PlsqlValidation` | 422 (registration form) |
| `-20011` | `register_user` dup email | `PlsqlConflict` | 422 ("Email already registered") |
| `-20030` | `create_parking_lot` not owner | `PlsqlForbidden` | 403 |
| `-20040` | `verify_parking_lot` / `reject_parking_lot` not owner-of-lot | `PlsqlForbidden` | 403 |
| `-20051` | `verify_parking_lot` only pending | `PlsqlConflict` | 422 (admin verification queue) |
| `-20061` | `reject_parking_lot` only pending | `PlsqlConflict` | 422 |
| `-20071` | `create_booking` lot not bookable | `PlsqlConflict` | 422 |
| `-20072` | `create_booking` no spots | `PlsqlConflict` | 422 |
| `-20080` | `cancel_booking` not your booking | `PlsqlForbidden` | 403 |
| `-20081` | `cancel_booking` past start_time | `PlsqlConflict` | 422 |
| `-20100` | `create_review` rating 1-5 | `PlsqlValidation` | 422 |
| `-20101` | `create_review` no completed booking | `PlsqlForbidden` | 422 ("Complete a booking first") |
| `-20102` | `create_review` already reviewed | `PlsqlConflict` | 422 |
| `ORA-20001` (`trg_parking_lots_status`) | missing rejection_reason | `PlsqlValidation` | 422 |
| `ORA-20002` (`trg_parking_lots_capacity`) | available > total | `PlsqlValidation` | 422 |

The translation lives in `OraclePlsqlCaller::translate()` and is the **only**
place where ORA codes become PHP exceptions. Controllers never see raw
`PDOException` / `OCIException`.

---

## 4. The other call sites

| HTTP | Procedure | Controller | Notes |
|---|---|---|---|
| `POST /register` | `register_user` | `AuthController@register` | Role restricted to `driver` / `owner` (admin not self-registerable). |
| `POST /lot-owner/parking-lots` | `create_parking_lot` | `LotOwner\ParkingLotController@store` | |
| `POST /admin/verification/{lot}/approve` | `verify_parking_lot` | `Admin\ParkingLotVerificationController@approve` | |
| `POST /admin/verification/{lot}/reject` | `reject_parking_lot` | `Admin\ParkingLotVerificationController@reject` | |
| `POST /driver/parking-lots/{lot}/book` | `create_booking` | `Driver\BookingController@store` | Worked example above. |
| `POST /driver/bookings/{booking}/cancel` | `cancel_booking` | `Driver\BookingController@cancel` | Two roles: driver (their own) and lot-owner (their lot). Proc branches on `users.role`. |
| (no HTTP — scheduled / owner action) | `complete_booking` | `LotOwner\BookingController@complete` | Sets status to `completed`, increments `available_spots`. |
| `POST /driver/parking-lots/{lot}/review` | `create_review` | `Driver\ReviewController@store` | Note `"COMMENT"` is a reserved word in Oracle — column is double-quoted in the INSERT. |

---

## 5. Time handling — a heads-up

The Oracle container in this dev environment is **UTC+6** while the host PHP
process is **UTC+0**. Any proc that compares `SYSTIMESTAMP` to a PHP-supplied
`start_time` will be 6 hours off unless the caller adjusts.

**Convention:** `create_booking` accepts the wall-clock `start_time` as the
authoritative value but uses `SYSTIMESTAMP` for the past-window check (so we
only need to worry about a past `start_time`, not a clock-skewed future one).
Probes / tests that want to book "right now" should use
`new \DateTimeImmutable('+12 hours')` (more than the 6 h skew + a margin).

---

## 6. Verifying the seam

There are two test layers:

1. **Feature tests** (`tests/Feature/*Test.php`) — exercise controllers end-to-end.
   They use `EloquentPlsqlCaller`, so they need no Oracle container. Assert HTTP
   responses, not row existence.
2. **`OracleProcedureBehaviorTest`** (`tests/Feature/OracleProcedureBehaviorTest.php`)
   — the contract tests. Each proc is called with happy-path inputs and a handful
   of negative cases (e.g. cancelling someone else's booking → `PlsqlForbidden`).
   Requires a live Oracle DB; runs via `.\bin\php-oracle.ps1 artisan test`.

In addition, **`tests/check_all_procs.php`** is a free-standing smoke test that
calls every procedure directly through PDO with proper OUT binds. It is the
fastest way to confirm "did the procedures install correctly after a code
change". Run it with `.\bin\php-oracle.ps1 tests\check_all_procs.php`.

---

## 7. File layout

```
app/
  Services/
    Plsql/
      PlsqlCallerContract.php            ── interface
      OraclePlsqlCaller.php              ── prod impl (PDO + bindParam)
      EloquentPlsqlCaller.php           ── test impl (Eloquent)
      PlsqlEnumMapper.php                ── BackedEnum <-> NUMBER(3)
      Exceptions/
        PlsqlException.php               ── abstract base
        PlsqlValidation.php              ── 422
        PlsqlNotFound.php                ── 404
        PlsqlConflict.php                ── 409
        PlsqlForbidden.php               ── 403
  Providers/
    PlsqlServiceProvider.php             ── binds the contract
bootstrap/
  providers.php                          ── registers PlsqlServiceProvider

database/plsql/
  00_helpers.sql                         ── plsql_enums package
  01_triggers.sql                        ── BEFORE INSERT/UPDATE triggers
  02_functions.sql                       ── read-side functions
  03_procedures.sql                      ── mutating procs
  04_views.sql                           ── aggregating views
  05_grants.sql                          ── grants
  uninstall.sql                          ── drop order

docs/
  PLSQL_CALLING_FLOW.md                  ── this file

tests/
  Feature/
    OracleProcedureBehaviorTest.php      ── real-Oracle contract tests
  check_all_procs.php                    ── smoke test (PDO probe)
  check_pkg_errors.php                   ── package compile check
  manual_oci_probe.php                   ── minimal Oracle connectivity probe
```