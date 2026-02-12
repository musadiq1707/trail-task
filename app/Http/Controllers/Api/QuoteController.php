<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GetQuoteRequest;
use App\Http\Resources\QuoteResource;
use App\Models\Listing;
use App\Services\QuoteService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class QuoteController extends Controller
{
    public function __construct(
        private QuoteService $quoteService
    ) {}

    public function index(GetQuoteRequest $request): JsonResponse
    {
        $listing = Listing::findOrFail($request->validated('listing_id'));
        $checkIn = Carbon::parse($request->validated('check_in'));
        $checkOut = Carbon::parse($request->validated('check_out'));
        $guests = (int) $request->validated('guests');

        $quote = $this->quoteService->getQuote($listing, $checkIn, $checkOut, $guests);

        return (new QuoteResource($quote))->toResponse($request)->setStatusCode(200);
    }
}
