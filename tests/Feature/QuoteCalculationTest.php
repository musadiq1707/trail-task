<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\PriceOverride;
use App\Models\UnavailableDate;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteCalculationTest extends TestCase
{
    use RefreshDatabase;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->listing = Listing::create([
            'title' => 'Test Listing',
            'base_price_per_night' => 100.00,
            'weekend_price_per_night' => 150.00,
            'cleaning_fee' => 50.00,
            'security_deposit' => 200.00,
            'min_nights' => 2,
            'max_guests' => 4,
        ]);
    }

    public function test_quote_returns_correct_structure_and_weekend_override_pricing(): void
    {
        $checkIn = Carbon::tomorrow();
        $checkOut = $checkIn->copy()->addDays(2);

        UnavailableDate::create([
            'listing_id' => $this->listing->id,
            'date' => $checkIn->copy()->addDays(5),
        ]);

        PriceOverride::create([
            'listing_id' => $this->listing->id,
            'date' => $checkIn->copy()->addDay()->format('Y-m-d'),
            'price' => 200.00,
        ]);

        $response = $this->getJson('/api/quote?' . http_build_query([
            'listing_id' => $this->listing->id,
            'check_in' => $checkIn->format('Y-m-d'),
            'check_out' => $checkOut->format('Y-m-d'),
            'guests' => 2,
        ]));

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'nightly_breakdown' => [
                    '*' => ['date', 'price'],
                ],
                'subtotal',
                'cleaning_fee',
                'deposit',
                'total',
            ],
        ]);

        $data = $response->json('data');
        $this->assertCount(2, $data['nightly_breakdown']);
        $this->assertEquals(50, $data['cleaning_fee']);
        $this->assertEquals(200, $data['deposit']);

        $subtotal = $data['nightly_breakdown'][0]['price'] + $data['nightly_breakdown'][1]['price'];
        $this->assertEqualsWithDelta($subtotal, $data['subtotal'], 0.01);
        $this->assertEqualsWithDelta($subtotal + 50, $data['total'], 0.01);
    }

    public function test_quote_rejects_when_guests_exceed_max(): void
    {
        $checkIn = Carbon::tomorrow();
        $checkOut = $checkIn->copy()->addDays(3);

        $response = $this->getJson('/api/quote?' . http_build_query([
            'listing_id' => $this->listing->id,
            'check_in' => $checkIn->format('Y-m-d'),
            'check_out' => $checkOut->format('Y-m-d'),
            'guests' => 5,
        ]));

        $response->assertUnprocessable();
    }

    public function test_quote_rejects_when_nights_less_than_minimum(): void
    {
        $checkIn = Carbon::tomorrow();
        $checkOut = $checkIn->copy()->addDay();

        $response = $this->getJson('/api/quote?' . http_build_query([
            'listing_id' => $this->listing->id,
            'check_in' => $checkIn->format('Y-m-d'),
            'check_out' => $checkOut->format('Y-m-d'),
            'guests' => 2,
        ]));

        $response->assertUnprocessable();
    }

    public function test_quote_rejects_when_dates_include_unavailable(): void
    {
        $checkIn = Carbon::tomorrow();
        $checkOut = $checkIn->copy()->addDays(3);

        UnavailableDate::create([
            'listing_id' => $this->listing->id,
            'date' => $checkIn->copy()->addDay(),
        ]);

        $response = $this->getJson('/api/quote?' . http_build_query([
            'listing_id' => $this->listing->id,
            'check_in' => $checkIn->format('Y-m-d'),
            'check_out' => $checkOut->format('Y-m-d'),
            'guests' => 2,
        ]));

        $response->assertUnprocessable();
    }
}
