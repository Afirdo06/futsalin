<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private User $budi;

    protected function setUp(): void
    {
        parent::setUp();
        // Waktu dibekukan: Selasa 1 Des 2026, 10:00 WIB.
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));
        $this->court = Court::factory()->create(['price_per_hour' => 100000, 'open_hour' => 8, 'close_hour' => 22]);
        $this->budi = User::factory()->create();
        Sanctum::actingAs($this->budi);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function pesan(string $mulai, int $jam = 1, ?Court $court = null)
    {
        return $this->postJson('/api/bookings', [
            'court_id' => ($court ?? $this->court)->id, 'starts_at' => $mulai, 'hours' => $jam,
        ]);
    }

    public function test_membuat_booking_menghitung_harga_dan_batas_bayar(): void
    {
        $this->pesan('2026-12-03 19:00', 2)
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total_price', 200000)
            ->assertJsonPath('data.pay_before', Carbon::now()->addMinutes(15)->toIso8601String());
    }

    public function test_jadwal_yang_beririsan_ditolak(): void
    {
        $this->pesan('2026-12-03 19:00', 2)->assertCreated();            // 19-21

        $this->pesan('2026-12-03 20:00')->assertStatus(409);             // di dalam
        $this->pesan('2026-12-03 18:00', 2)->assertStatus(409);          // menimpa awal
        $this->pesan('2026-12-03 20:00', 2)->assertStatus(409);          // menimpa akhir
        $this->pesan('2026-12-03 21:00')->assertCreated();               // tepat setelahnya boleh
        $this->pesan('2026-12-03 18:00')->assertCreated();               // tepat sebelumnya boleh
    }

    public function test_lapangan_berbeda_tidak_bentrok(): void
    {
        $lain = Court::factory()->create();
        $this->pesan('2026-12-03 19:00')->assertCreated();
        $this->pesan('2026-12-03 19:00', 1, $lain)->assertCreated();
    }

    public function test_aturan_jam_dan_durasi(): void
    {
        $this->pesan('2026-12-03 19:30')->assertUnprocessable();         // bukan awal jam
        $this->pesan('2026-12-03 07:00')->assertUnprocessable();         // sebelum buka
        $this->pesan('2026-12-03 21:00', 2)->assertUnprocessable();      // melewati jam tutup
        $this->pesan('2026-12-03 21:00', 1)->assertCreated();            // pas sampai jam tutup
        $this->pesan('2026-12-03 10:00', 4)->assertUnprocessable();      // terlalu lama
        $this->pesan('2026-12-03 10:00', 0)->assertUnprocessable();
        $this->pesan('2026-12-01 09:00')->assertUnprocessable();         // sudah lewat
        $this->pesan('2026-12-01 10:00')->assertUnprocessable();         // tepat sekarang pun lewat
        $this->pesan('besok sore')->assertUnprocessable();
    }

    public function test_lapangan_nonaktif_tidak_bisa_dipesan(): void
    {
        $this->court->update(['is_active' => false]);
        $this->pesan('2026-12-03 19:00')->assertStatus(409);
    }

    public function test_bayar_mengubah_status_dan_tidak_bisa_diulang(): void
    {
        $id = $this->pesan('2026-12-03 19:00')->json('data.id');

        $this->postJson("/api/bookings/$id/pay")->assertOk()->assertJsonPath('data.status', 'paid');
        $this->postJson("/api/bookings/$id/pay")->assertStatus(409);
    }

    public function test_booking_pending_kedaluwarsa_melepas_jadwal_dan_tidak_bisa_dibayar(): void
    {
        $id = $this->pesan('2026-12-03 19:00')->json('data.id');

        Carbon::setTestNow(Carbon::now()->addMinutes(16));

        $this->pesan('2026-12-03 19:00', 1)->assertCreated();            // jadwal sudah lepas
        $this->postJson("/api/bookings/$id/pay")->assertStatus(409);     // terlambat bayar
        $this->assertSame(BookingStatus::Cancelled, Booking::find($id)->status);
    }

    public function test_dua_booking_pending_tidak_bisa_menempati_jadwal_yang_sama_sebelum_kedaluwarsa(): void
    {
        $this->pesan('2026-12-03 19:00')->assertCreated();
        Carbon::setTestNow(Carbon::now()->addMinutes(14));
        $this->pesan('2026-12-03 19:00')->assertStatus(409);
    }

    public function test_pelanggan_hanya_melihat_booking_sendiri(): void
    {
        $milikBudi = Booking::factory()->for($this->budi, 'user')->for($this->court)->create();
        $milikLain = Booking::factory()->for($this->court)->create(['starts_at' => '2026-12-04 19:00', 'ends_at' => '2026-12-04 20:00']);

        $this->getJson('/api/bookings')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $milikBudi->id);
        $this->getJson("/api/bookings/{$milikLain->id}")->assertNotFound();
        $this->postJson("/api/bookings/{$milikLain->id}/pay")->assertNotFound();
        $this->postJson("/api/bookings/{$milikLain->id}/cancel")->assertNotFound();
    }

    public function test_admin_melihat_semua_booking_beserta_data_pelanggan(): void
    {
        Booking::factory()->for($this->court)->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/bookings')->assertOk()->assertJsonCount(1, 'data')->assertJsonStructure(['data' => [['customer' => ['name', 'phone']]]]);
    }

    public function test_data_pelanggan_tidak_bocor_ke_pelanggan_lain(): void
    {
        Booking::factory()->for($this->budi, 'user')->for($this->court)->create();
        $this->getJson('/api/bookings')->assertJsonMissingPath('data.0.customer');
    }

    public function test_pelanggan_tidak_bisa_membatalkan_mepet_jam_main(): void
    {
        $dekat = Booking::factory()->for($this->budi, 'user')->for($this->court)->create([
            'starts_at' => Carbon::now()->addMinutes(90), 'ends_at' => Carbon::now()->addMinutes(150),
        ]);
        $jauh = Booking::factory()->for($this->budi, 'user')->for($this->court)->create([
            'starts_at' => Carbon::now()->addDay()->setTime(19, 0), 'ends_at' => Carbon::now()->addDay()->setTime(20, 0),
        ]);

        $this->postJson("/api/bookings/{$dekat->id}/cancel")->assertUnprocessable();
        $this->postJson("/api/bookings/{$jauh->id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson("/api/bookings/{$jauh->id}/cancel")->assertStatus(409);
    }

    public function test_admin_boleh_membatalkan_kapan_saja(): void
    {
        $dekat = Booking::factory()->for($this->court)->create([
            'starts_at' => Carbon::now()->addMinutes(30), 'ends_at' => Carbon::now()->addMinutes(90),
        ]);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson("/api/bookings/{$dekat->id}/cancel")->assertOk();
    }

    public function test_pembatalan_melepas_jadwal(): void
    {
        $id = $this->pesan('2026-12-03 19:00')->json('data.id');
        $this->pesan('2026-12-03 19:00')->assertStatus(409);

        $this->postJson("/api/bookings/$id/cancel")->assertOk();
        $this->pesan('2026-12-03 19:00')->assertCreated();
    }

    public function test_filter_status_dan_validasinya(): void
    {
        Booking::factory()->for($this->budi, 'user')->for($this->court)->create();
        Booking::factory()->pending()->for($this->budi, 'user')->for($this->court)->create(['starts_at' => '2026-12-05 19:00', 'ends_at' => '2026-12-05 20:00']);

        $this->getJson('/api/bookings?status=pending')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/bookings?status=ngawur')->assertUnprocessable();
    }

    public function test_ketersediaan_menandai_slot_terpakai_dan_slot_lewat(): void
    {
        $this->pesan('2026-12-01 19:00', 2)->assertCreated();             // hari ini 19-21

        $res = $this->getJson("/api/courts/{$this->court->id}/availability?date=2026-12-01")->assertOk();
        $slots = collect($res->json('slots'))->keyBy('start');

        $this->assertCount(14, $slots);                                  // 08:00 sampai 21:00
        $this->assertFalse($slots['09:00']['available'], 'jam yang sudah lewat tidak tersedia');
        $this->assertTrue($slots['15:00']['available']);
        $this->assertFalse($slots['19:00']['available']);
        $this->assertFalse($slots['20:00']['available']);
        $this->assertTrue($slots['21:00']['available']);

        $this->getJson("/api/courts/{$this->court->id}/availability")->assertUnprocessable();
    }

    public function test_perintah_expire_melepas_booking_pending_lama(): void
    {
        $lama = Booking::factory()->pending()->for($this->court)->create(['expires_at' => Carbon::now()->subMinute()]);
        $baru = Booking::factory()->pending()->for($this->court)->create(['starts_at' => '2026-12-05 19:00', 'ends_at' => '2026-12-05 20:00']);
        $lunas = Booking::factory()->for($this->court)->create(['starts_at' => '2026-12-06 19:00', 'ends_at' => '2026-12-06 20:00']);

        $this->artisan('bookings:expire')->expectsOutput('1 booking dilepas.')->assertSuccessful();

        $this->assertSame(BookingStatus::Cancelled, $lama->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $baru->fresh()->status);
        $this->assertSame(BookingStatus::Paid, $lunas->fresh()->status);
    }
}
