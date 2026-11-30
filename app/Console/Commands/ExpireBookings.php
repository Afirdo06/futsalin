<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:expire')]
#[Description('Batalkan booking pending yang sudah lewat batas waktu bayar')]
class ExpireBookings extends Command
{
    public function handle(BookingService $bookings): int
    {
        $this->info($bookings->expireStale().' booking dilepas.');

        return self::SUCCESS;
    }
}
