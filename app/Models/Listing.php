<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    protected $fillable = [
        'title',
        'base_price_per_night',
        'weekend_price_per_night',
        'cleaning_fee',
        'security_deposit',
        'min_nights',
        'max_guests',
    ];

    protected function casts(): array
    {
        return [
            'base_price_per_night' => 'decimal:2',
            'weekend_price_per_night' => 'decimal:2',
            'cleaning_fee' => 'decimal:2',
            'security_deposit' => 'decimal:2',
            'min_nights' => 'integer',
            'max_guests' => 'integer',
        ];
    }

    public function unavailableDates(): HasMany
    {
        return $this->hasMany(UnavailableDate::class);
    }

    public function priceOverrides(): HasMany
    {
        return $this->hasMany(PriceOverride::class);
    }

    public function bookingHolds(): HasMany
    {
        return $this->hasMany(BookingHold::class);
    }
}
