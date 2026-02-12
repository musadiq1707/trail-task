<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\PriceOverride;
use Illuminate\Database\Seeder;

class PriceOverrideSeeder extends Seeder
{
    public function run(): void
    {
        $listing1 = Listing::where('title', 'Luxury Marina View Apartment')->first();
        $listing2 = Listing::where('title', 'Desert Villa with Pool')->first();

        $overrides1 = [
            ['date' => now()->addDays(10)->format('Y-m-d'), 'price' => 600.00],
            ['date' => now()->addDays(11)->format('Y-m-d'), 'price' => 600.00],
            ['date' => now()->addDays(25)->format('Y-m-d'), 'price' => 499.00],
        ];

        foreach ($overrides1 as $row) {
            PriceOverride::create([
                'listing_id' => $listing1->id,
                'date' => $row['date'],
                'price' => $row['price'],
            ]);
        }

        $overrides2 = [
            ['date' => now()->addDays(14)->format('Y-m-d'), 'price' => 1100.00],
            ['date' => now()->addDays(30)->format('Y-m-d'), 'price' => 850.00],
        ];

        foreach ($overrides2 as $row) {
            PriceOverride::create([
                'listing_id' => $listing2->id,
                'date' => $row['date'],
                'price' => $row['price'],
            ]);
        }
    }
}
