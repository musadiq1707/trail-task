<?php

namespace Database\Seeders;

use App\Models\Listing;
use Illuminate\Database\Seeder;

class ListingSeeder extends Seeder
{
    public function run(): void
    {
        Listing::insert([
            [
                'title' => 'Luxury Marina View Apartment',
                'base_price_per_night' => 450.00,
                'weekend_price_per_night' => 550.00,
                'cleaning_fee' => 150.00,
                'security_deposit' => 500.00,
                'min_nights' => 2,
                'max_guests' => 6,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Desert Villa with Pool',
                'base_price_per_night' => 780.00,
                'weekend_price_per_night' => 920.00,
                'cleaning_fee' => 250.00,
                'security_deposit' => 1000.00,
                'min_nights' => 3,
                'max_guests' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
