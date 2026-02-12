<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\UnavailableDate;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class UnavailableDateSeeder extends Seeder
{
    public function run(): void
    {
        $listing1 = Listing::where('title', 'Luxury Marina View Apartment')->first();
        $listing2 = Listing::where('title', 'Desert Villa with Pool')->first();

        $listing1Unavailable = [
            now()->addDays(5)->format('Y-m-d'),
            now()->addDays(6)->format('Y-m-d'),
            now()->addDays(12)->format('Y-m-d'),
            now()->addDays(20)->format('Y-m-d'),
            now()->addDays(21)->format('Y-m-d'),
        ];

        foreach ($listing1Unavailable as $date) {
            UnavailableDate::create([
                'listing_id' => $listing1->id,
                'date' => $date,
            ]);
        }

        $listing2Unavailable = [
            now()->addDays(7)->format('Y-m-d'),
            now()->addDays(8)->format('Y-m-d'),
            now()->addDays(15)->format('Y-m-d'),
        ];

        foreach ($listing2Unavailable as $date) {
            UnavailableDate::create([
                'listing_id' => $listing2->id,
                'date' => $date,
            ]);
        }
    }
}
