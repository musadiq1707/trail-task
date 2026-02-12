<?php

namespace Tests\Feature;

use App\Models\BookingHold;
use App\Models\Listing;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OverlappingHoldTest extends TestCase
{
    use RefreshDatabase;

    public function test_prevents_overlapping_hold(): void
    {
        $listing = Listing::create([
            'title' => 'Test Listing',
            'base_price_per_night' => 100.00,
            'weekend_price_per_night' => 150.00,
            'cleaning_fee' => 50.00,
            'security_deposit' => 200.00,
            'min_nights' => 2,
            'max_guests' => 4,
        ]);

        $checkIn = Carbon::tomorrow();
        $checkOut = $checkIn->copy()->addDays(3);

        BookingHold::create([
            'listing_id' => $listing->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => 2,
            'total_price' => 350.00,
            'status' => BookingHold::STATUS_PENDING,
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->assertSame(1, BookingHold::where('listing_id', $listing->id)->count());

        $response = $this->postJson('/api/holds', [
            'listing_id' => $listing->id,
            'check_in' => $checkIn->format('Y-m-d'),
            'check_out' => $checkOut->format('Y-m-d'),
            'guests' => 2,
            'total_price' => 350.00,
        ]);

        $response->assertStatus(409);
        $this->assertSame(1, BookingHold::where('listing_id', $listing->id)->count());
    }

    public function test_allows_non_overlapping_hold(): void
    {
        $listing = Listing::create([
            'title' => 'Test Listing',
            'base_price_per_night' => 100.00,
            'weekend_price_per_night' => 150.00,
            'cleaning_fee' => 50.00,
            'security_deposit' => 200.00,
            'min_nights' => 2,
            'max_guests' => 4,
        ]);

        $firstStart = Carbon::today()->addDays(10);
        $firstEnd = $firstStart->copy()->addDays(2);
        $secondStart = Carbon::today()->addDays(20);
        $secondEnd = $secondStart->copy()->addDays(2);

        BookingHold::create([
            'listing_id' => $listing->id,
            'check_in' => $firstStart,
            'check_out' => $firstEnd,
            'guests' => 2,
            'total_price' => 250.00,
            'status' => BookingHold::STATUS_PENDING,
            'expires_at' => now()->addMinutes(15),
        ]);

        $response = $this->postJson('/api/holds', [
            'listing_id' => $listing->id,
            'check_in' => $secondStart->format('Y-m-d'),
            'check_out' => $secondEnd->format('Y-m-d'),
            'guests' => 2,
            'total_price' => 250.00,
        ]);

        $response->assertCreated();
        $this->assertSame(2, BookingHold::where('listing_id', $listing->id)->count());
    }
}
