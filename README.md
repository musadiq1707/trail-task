# Booking Quote & Hold API

Laravel 12 API for booking quotes and temporary holds. Uses UAE weekend (Friday & Saturday) for pricing and enforces non-overlapping holds with concurrency-safe logic.

## Setup

1. Copy environment and install dependencies:

```bash
cp .env.example .env
composer install
php artisan key:generate
```

2. Configure database in `.env` (e.g. MySQL or SQLite).

3. Run migrations and seed:

```bash
php artisan migrate
php artisan db:seed
```

4. Run the application:

```bash
php artisan serve
```

API base URL: `http://localhost:8000/api`

## Example API Requests

### Get a quote

```bash
curl -X GET "http://localhost:8000/api/quote?listing_id=1&check_in=2025-03-01&check_out=2025-03-04&guests=2"
```

Response (200): JSON with `nightly_breakdown`, `subtotal`, `cleaning_fee`, `deposit`, `total`.

### Create a hold

```bash
curl -X POST "http://localhost:8000/api/holds" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"listing_id":1,"check_in":"2025-03-01","check_out":"2025-03-04","guests":2,"total_price":1550.00}'
```

Response (201): JSON with hold details including `id`, `expires_at` (15 minutes from creation), `status: "pending"`.

### Confirm a hold

```bash
curl -X POST "http://localhost:8000/api/holds/1/confirm" \
  -H "Accept: application/json"
```

Response (200): JSON with updated hold (`status: "confirmed"`). Returns 404 if hold not found, 422 if expired, 409 if not pending.

## Concurrency: Why This Prevents Race Conditions

Hold creation runs inside a **database transaction**. Before inserting a new hold, the code selects all existing holds for the same listing that **overlap** the requested date range using:

```php
BookingHold::query()
    ->where('listing_id', $listing->id)
    ->where(/* overlapping range: check_in < requested_check_out && check_out > requested_check_in */)
    ->whereIn('status', ['pending', 'confirmed'])
    ->lockForUpdate()
    ->exists();
```

`lockForUpdate()` issues `SELECT ... FOR UPDATE`. That means:

1. The database **locks** the rows that match the overlap query until the transaction commits or rolls back.
2. A second concurrent request that tries to create an overlapping hold will **block** on the same lock until the first transaction finishes.
3. When the first transaction commits, the new hold row exists. The second request then sees that overlap exists and returns 409 instead of inserting.
4. If the first transaction rolls back, the second request proceeds and can insert after re-checking.

So two requests cannot both pass the “no overlapping hold” check and then both insert: the second one waits, then re-evaluates with the updated data. Serializing the overlap check and insert inside a transaction with row locking removes the race.

## Tests

```bash
composer test
```

Or:

```bash
php artisan test
```

Feature tests include:

- **QuoteCalculationTest**: quote structure, weekend/override pricing, validation (guests, min nights, unavailable dates).
- **OverlappingHoldTest**: overlapping hold returns 409 and no duplicate hold; non-overlapping hold succeeds.

## Project Structure

- **Migrations**: `listings`, `unavailable_dates`, `price_overrides`, `booking_holds`
- **Models**: `App\Models\Listing`, `UnavailableDate`, `PriceOverride`, `BookingHold`
- **Services**: `App\Services\QuoteService`, `HoldService` (business logic)
- **Controllers**: `App\Http\Controllers\Api\QuoteController`, `HoldController` (thin)
- **Form Requests**: `GetQuoteRequest`, `StoreHoldRequest`
- **API Resources**: `QuoteResource`, `HoldResource`
- **Routes**: `routes/api.php` (GET `/api/quote`, POST `/api/holds`, POST `/api/holds/{id}/confirm`)
