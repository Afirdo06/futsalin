<?php

namespace App\Http\Resources;

use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Court */
class CourtResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price_per_hour' => $this->price_per_hour,
            'open_hour' => $this->open_hour,
            'close_hour' => $this->close_hour,
            'is_active' => $this->is_active,
        ];
    }
}
