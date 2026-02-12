<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'nightly_breakdown' => $this->resource['nightly_breakdown'],
            'subtotal' => $this->resource['subtotal'],
            'cleaning_fee' => $this->resource['cleaning_fee'],
            'deposit' => $this->resource['deposit'],
            'total' => $this->resource['total'],
        ];
    }
}
