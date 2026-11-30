<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh aturan bisnis booking ada di sini, terpisah dari controller,
 * supaya bisa dites tanpa HTTP dan dipakai ulang (misalnya oleh perintah terjadwal).
 */
class BookingService
{
    public const MIN_HOURS = 1;

    public const MAX_HOURS = 3;

    /** Menit yang diberikan untuk membayar sebelum jadwal dilepas kembali. */
    public const PAY_WINDOW_MINUTES = 15;

    /** Pelanggan hanya boleh membatalkan paling lambat sekian jam sebelum main. */
    public const CANCEL_BEFORE_HOURS = 2;

    public function create(User $user, Court $court, Carbon $start, int $hours): Booking
    {
        $end = $start->copy()->addHours($hours);
        $this->assertBookable($court, $start, $hours);

        return DB::transaction(function () use ($user, $court, $start, $end, $hours) {
            // Kunci baris lapangan: dua permintaan bersamaan untuk jam yang sama
            // diserialkan, sehingga hanya satu yang lolos pemeriksaan bentrok.
            Court::whereKey($court->id)->lockForUpdate()->first();

            $clash = Booking::where('court_id', $court->id)
                ->holdingSlot()
                ->overlapping($start, $end)
                ->exists();
            if ($clash) {
                throw new BookingException('Jadwal tersebut sudah dipesan.', 409);
            }

            return Booking::create([
                'user_id' => $user->id,
                'court_id' => $court->id,
                'starts_at' => $start,
                'ends_at' => $end,
                'total_price' => $court->price_per_hour * $hours,
                'status' => BookingStatus::Pending,
                'expires_at' => now()->addMinutes(self::PAY_WINDOW_MINUTES),
            ]);
        });
    }

    private function assertBookable(Court $court, Carbon $start, int $hours): void
    {
        if (! $court->is_active) {
            throw new BookingException('Lapangan sedang tidak tersedia.', 409);
        }
        if ($hours < self::MIN_HOURS || $hours > self::MAX_HOURS) {
            throw new BookingException(sprintf('Durasi harus %d sampai %d jam.', self::MIN_HOURS, self::MAX_HOURS));
        }
        if ($start->minute !== 0 || $start->second !== 0) {
            throw new BookingException('Jam mulai harus tepat di awal jam, misalnya 19:00.');
        }
        if ($start->lte(now())) {
            throw new BookingException('Jam mulai harus di masa depan.');
        }
        if ($start->hour < $court->open_hour || $start->hour + $hours > $court->close_hour) {
            throw new BookingException(sprintf(
                'Di luar jam operasional (%02d:00 sampai %02d:00).',
                $court->open_hour,
                $court->close_hour,
            ));
        }
    }

    /**
     * Pembayaran disimulasikan: mengubah pending menjadi paid selama belum lewat batas bayar.
     * Untuk produksi, bagian ini dipanggil oleh webhook penyedia pembayaran.
     */
    public function pay(Booking $booking): Booking
    {
        $paid = DB::transaction(function () use ($booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== BookingStatus::Pending) {
                throw new BookingException('Hanya booking berstatus pending yang bisa dibayar.', 409);
            }
            if ($booking->isExpired()) {
                // Pembatalan harus tersimpan, jadi exception baru dilempar setelah transaksi selesai.
                $this->markCancelled($booking);

                return null;
            }

            $booking->update(['status' => BookingStatus::Paid, 'paid_at' => now(), 'expires_at' => null]);

            return $booking;
        });

        if ($paid === null) {
            throw new BookingException('Batas waktu pembayaran sudah habis; booking dibatalkan.', 409);
        }

        return $paid;
    }

    public function cancel(Booking $booking, User $by): Booking
    {
        if ($booking->status === BookingStatus::Cancelled) {
            throw new BookingException('Booking sudah dibatalkan.', 409);
        }
        if (! $by->isAdmin() && now()->addHours(self::CANCEL_BEFORE_HOURS)->gt($booking->starts_at)) {
            throw new BookingException(sprintf(
                'Pembatalan hanya bisa dilakukan paling lambat %d jam sebelum jam main.',
                self::CANCEL_BEFORE_HOURS,
            ));
        }

        $this->markCancelled($booking);

        return $booking;
    }

    /** Melepas semua booking pending yang sudah lewat batas bayar. Mengembalikan jumlahnya. */
    public function expireStale(): int
    {
        return Booking::where('status', BookingStatus::Pending->value)
            ->where('expires_at', '<=', now())
            ->update(['status' => BookingStatus::Cancelled->value, 'cancelled_at' => now()]);
    }

    private function markCancelled(Booking $booking): void
    {
        $booking->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);
    }

    /**
     * Daftar slot per jam pada satu tanggal beserta ketersediaannya.
     *
     * @return list<array{start: string, end: string, available: bool}>
     */
    public function availability(Court $court, Carbon $date): array
    {
        $dayStart = $date->copy()->startOfDay();
        $taken = Booking::where('court_id', $court->id)
            ->holdingSlot()
            ->overlapping($dayStart, $dayStart->copy()->addDay())
            ->get(['starts_at', 'ends_at']);

        $slots = [];
        for ($h = $court->open_hour; $h < $court->close_hour; $h++) {
            $start = $dayStart->copy()->setTime($h, 0);
            $end = $start->copy()->addHour();
            $free = $court->is_active
                && $start->gt(now())
                && $taken->every(fn ($b) => ! ($b->starts_at->lt($end) && $b->ends_at->gt($start)));

            $slots[] = ['start' => $start->format('H:i'), 'end' => $end->format('H:i'), 'available' => $free];
        }

        return $slots;
    }
}
