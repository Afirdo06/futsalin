<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

/** Tes murni (tanpa database) untuk logika kedaluwarsa pada model Booking. */
class BookingModelTest extends TestCase
{
    private function booking(BookingStatus $status, ?Carbon $expiresAt): Booking
    {
        return new Booking(['status' => $status, 'expires_at' => $expiresAt]);
    }

    public function test_pending_yang_lewat_batas_bayar_dianggap_kedaluwarsa(): void
    {
        $now = Carbon::create(2026, 12, 1, 10, 0, 0);

        $this->assertTrue($this->booking(BookingStatus::Pending, $now->copy()->subMinute())->isExpired($now));
        $this->assertTrue($this->booking(BookingStatus::Pending, $now->copy())->isExpired($now), 'tepat di batas dianggap habis');
        $this->assertFalse($this->booking(BookingStatus::Pending, $now->copy()->addMinute())->isExpired($now));
    }

    public function test_status_selain_pending_tidak_pernah_kedaluwarsa(): void
    {
        $now = Carbon::create(2026, 12, 1, 10, 0, 0);
        $lampau = $now->copy()->subDay();

        $this->assertFalse($this->booking(BookingStatus::Paid, $lampau)->isExpired($now));
        $this->assertFalse($this->booking(BookingStatus::Cancelled, $lampau)->isExpired($now));
        $this->assertFalse($this->booking(BookingStatus::Pending, null)->isExpired($now));
    }
}
