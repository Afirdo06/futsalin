<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Booking */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'court' => new CourtResource($this->whenLoaded('court')),
            'customer' => $this->when($request->user()?->isAdmin(), fn () => [
                'id' => $this->user_id,
                'name' => $this->user?->name,
                'phone' => $this->user?->phone,
            ]),
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'total_price' => $this->total_price,
            'status' => $this->status->value,
            'pay_before' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
