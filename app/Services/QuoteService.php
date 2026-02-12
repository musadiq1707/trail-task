<?php

namespace App\Services;

use App\Models\Listing;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class QuoteService
{
    private const UAE_WEEKEND_FRIDAY = Carbon::FRIDAY;
    private const UAE_WEEKEND_SATURDAY = Carbon::SATURDAY;

    public function getQuote(Listing $listing, Carbon $checkIn, Carbon $checkOut, int $guests): array
    {
        $this->validate($listing, $checkIn, $checkOut, $guests);

        $nights = $checkIn->diffInDays($checkOut);
        $dateRange = CarbonPeriod::create($checkIn->copy()->startOfDay(), $checkOut->copy()->subDay());

        $unavailableDates = $listing->unavailableDates()
            ->whereBetween('date', [$checkIn->toDateString(), $checkOut->copy()->subDay()->toDateString()])
            ->pluck('date')
            ->map(fn ($d) => $d->format('Y-m-d'))
            ->flip();

        foreach ($dateRange as $date) {
            if ($unavailableDates->has($date->format('Y-m-d'))) {
                throw ValidationException::withMessages([
                    'check_in' => ['Selected dates include an unavailable date: ' . $date->format('Y-m-d') . '.'],
                ]);
            }
        }

        $overridesByDate = $listing->priceOverrides()
            ->whereBetween('date', [$checkIn->toDateString(), $checkOut->copy()->subDay()->toDateString()])
            ->get()
            ->keyBy(fn ($o) => Carbon::parse($o->date)->format('Y-m-d'));

        $nightlyBreakdown = [];
        $subtotal = '0';

        foreach ($dateRange as $date) {
            $dateStr = $date->format('Y-m-d');
            $price = $overridesByDate->has($dateStr)
                ? (string) $overridesByDate->get($dateStr)->price
                : $this->basePriceForDate($listing, $date);
            $nightlyBreakdown[] = [
                'date' => $dateStr,
                'price' => (float) $price,
            ];
            $subtotal = bcadd($subtotal, $price, 2);
        }

        $cleaningFee = (string) $listing->cleaning_fee;
        $deposit = (string) $listing->security_deposit;
        $total = bcadd($subtotal, $cleaningFee, 2);

        return [
            'nightly_breakdown' => $nightlyBreakdown,
            'subtotal' => (float) $subtotal,
            'cleaning_fee' => (float) $cleaningFee,
            'deposit' => (float) $deposit,
            'total' => (float) $total,
        ];
    }

    private function validate(Listing $listing, Carbon $checkIn, Carbon $checkOut, int $guests): void
    {
        $validator = Validator::make(
            [
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'guests' => $guests,
            ],
            [
                'check_out' => ['after:check_in'],
                'guests' => ['required', 'integer', 'min:1', 'lte:' . $listing->max_guests],
            ],
            [
                'guests.lte' => 'Guest count must not exceed ' . $listing->max_guests . ' for this listing.',
            ]
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $nights = $checkIn->diffInDays($checkOut);
        if ($nights < $listing->min_nights) {
            throw ValidationException::withMessages([
                'check_in' => ['Minimum stay is ' . $listing->min_nights . ' nights.'],
            ]);
        }
    }

    private function basePriceForDate(Listing $listing, Carbon $date): string
    {
        $dayOfWeek = $date->dayOfWeek;
        if ($dayOfWeek === self::UAE_WEEKEND_FRIDAY || $dayOfWeek === self::UAE_WEEKEND_SATURDAY) {
            return (string) $listing->weekend_price_per_night;
        }
        return (string) $listing->base_price_per_night;
    }
}
