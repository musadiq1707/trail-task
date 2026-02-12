<?php

namespace App\Services;

use App\Models\BookingHold;
use App\Models\Listing;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class HoldService
{
    private const HOLD_EXPIRY_MINUTES = 15;

    public function createHold(Listing $listing, Carbon $checkIn, Carbon $checkOut, int $guests, string $totalPrice): BookingHold
    {
        return DB::transaction(function () use ($listing, $checkIn, $checkOut, $guests, $totalPrice) {
            $overlapping = BookingHold::query()
                ->where('listing_id', $listing->id)
                ->where(function ($q) use ($checkIn, $checkOut) {
                    $q->where('check_in', '<', $checkOut->toDateString())
                        ->where('check_out', '>', $checkIn->toDateString());
                })
                ->whereIn('status', [BookingHold::STATUS_PENDING, BookingHold::STATUS_CONFIRMED])
                ->lockForUpdate()
                ->exists();

            if ($overlapping) {
                throw new ConflictHttpException('A hold already exists for the selected dates.');
            }

            return BookingHold::create([
                'listing_id' => $listing->id,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'guests' => $guests,
                'total_price' => $totalPrice,
                'status' => BookingHold::STATUS_PENDING,
                'expires_at' => now()->addMinutes(self::HOLD_EXPIRY_MINUTES),
            ]);
        });
    }

    public function confirmHold(int $id): BookingHold
    {
        $hold = BookingHold::find($id);

        if (! $hold) {
            throw new NotFoundHttpException('Hold not found.');
        }

        if ($hold->isExpired()) {
            throw new HttpException(422, 'Hold has expired.');
        }

        if (! $hold->isPending()) {
            throw new ConflictHttpException('Hold is no longer pending.');
        }

        $hold->update(['status' => BookingHold::STATUS_CONFIRMED]);

        return $hold->fresh();
    }
}
