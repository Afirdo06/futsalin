<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDays(2)->setTime(19, 0);

        return [
            'user_id' => User::factory(),
            'court_id' => Court::factory(),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHour(),
            'total_price' => 100000,
            'status' => BookingStatus::Paid,
            'paid_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Pending,
            'expires_at' => now()->addMinutes(15),
            'paid_at' => null,
        ]);
    }
}
