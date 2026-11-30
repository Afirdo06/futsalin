<?php

namespace App\Models;

use Database\Factories\CourtFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'price_per_hour', 'open_hour', 'close_hour', 'is_active'])]
class Court extends Model
{
    /** @use HasFactory<CourtFactory> */
    use HasFactory;

    /** Nilai bawaan juga berlaku pada objek yang baru dibuat, tidak hanya di database. */
    protected $attributes = [
        'open_hour' => 8,
        'close_hour' => 22,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'price_per_hour' => 'integer',
            'open_hour' => 'integer',
            'close_hour' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
