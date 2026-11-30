<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['user_id', 'court_id', 'starts_at', 'ends_at', 'total_price', 'status', 'expires_at', 'paid_at', 'cancelled_at'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'total_price' => 'integer',
            'status' => BookingStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /**
     * Booking yang masih "memegang" jadwal: sudah dibayar, atau pending yang belum lewat batas bayar.
     */
    public function scopeHoldingSlot(Builder $query, ?Carbon $now = null): Builder
    {
        $now ??= now();

        return $query->where(function (Builder $q) use ($now) {
            $q->where('status', BookingStatus::Paid->value)
                ->orWhere(function (Builder $q) use ($now) {
                    $q->where('status', BookingStatus::Pending->value)
                        ->where('expires_at', '>', $now);
                });
        });
    }

    /** Booking yang jam mainnya beririsan dengan [start, end). */
    public function scopeOverlapping(Builder $query, Carbon $start, Carbon $end): Builder
    {
        return $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }

    public function isExpired(?Carbon $now = null): bool
    {
        return $this->status === BookingStatus::Pending
            && $this->expires_at !== null
            && $this->expires_at->lte($now ?? now());
    }
}
