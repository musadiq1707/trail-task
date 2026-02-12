<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHoldRequest;
use App\Http\Resources\HoldResource;
use App\Models\Listing;
use App\Services\HoldService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class HoldController extends Controller
{
    public function __construct(
        private HoldService $holdService
    ) {}

    public function store(StoreHoldRequest $request): JsonResponse
    {
        $listing = Listing::findOrFail($request->validated('listing_id'));

        $checkIn = Carbon::parse($request->validated('check_in'));
        $checkOut = Carbon::parse($request->validated('check_out'));
        $guests = (int) $request->validated('guests');
        $totalPrice = (string) $request->validated('total_price');

        try {
            $hold = $this->holdService->createHold($listing, $checkIn, $checkOut, $guests, $totalPrice);
        } catch (ConflictHttpException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return (new HoldResource($hold))->toResponse($request)->setStatusCode(201);
    }

    public function confirm(int $id): JsonResponse
    {
        try {
            $hold = $this->holdService->confirmHold($id);
        } catch (NotFoundHttpException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ConflictHttpException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return (new HoldResource($hold))->toResponse(request());
    }
}
