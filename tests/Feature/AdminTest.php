<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelanggan_ditolak_di_semua_rute_admin(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $court = Court::factory()->create();

        $this->postJson('/api/admin/courts', ['name' => 'X', 'price_per_hour' => 50000])->assertForbidden();
        $this->putJson("/api/admin/courts/{$court->id}", ['name' => 'Y'])->assertForbidden();
        $this->deleteJson("/api/admin/courts/{$court->id}")->assertForbidden();
        $this->getJson('/api/admin/report?from=2026-12-01&to=2026-12-31')->assertForbidden();
    }

    public function test_admin_mengelola_lapangan(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $id = $this->postJson('/api/admin/courts', ['name' => 'Lapangan Baru', 'price_per_hour' => 90000])
            ->assertCreated()->assertJsonPath('data.open_hour', 8)->json('data.id');

        $this->putJson("/api/admin/courts/$id", ['price_per_hour' => 95000])->assertOk()->assertJsonPath('data.price_per_hour', 95000);
        $this->deleteJson("/api/admin/courts/$id")->assertNoContent();
        $this->assertDatabaseMissing('courts', ['id' => $id]);
    }

    public function test_validasi_lapangan(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/admin/courts', ['name' => 'X', 'price_per_hour' => 10])->assertUnprocessable()->assertJsonValidationErrors('price_per_hour');
        $this->postJson('/api/admin/courts', ['name' => 'X', 'price_per_hour' => 50000, 'open_hour' => 20, 'close_hour' => 10])
            ->assertUnprocessable()->assertJsonValidationErrors('close_hour');
    }

    public function test_lapangan_dengan_riwayat_tidak_bisa_dihapus(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $booking = Booking::factory()->create();

        $this->deleteJson("/api/admin/courts/{$booking->court_id}")->assertStatus(409);
        $this->assertDatabaseHas('courts', ['id' => $booking->court_id]);
    }

    public function test_pelanggan_hanya_melihat_lapangan_aktif(): void
    {
        Court::factory()->create(['is_active' => true]);
        Court::factory()->create(['is_active' => false]);

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/courts')->assertOk()->assertJsonCount(1, 'data');

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/courts')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_laporan_hanya_menghitung_booking_lunas_dalam_rentang(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $a = Court::factory()->create(['name' => 'A']);
        $b = Court::factory()->create(['name' => 'B']);

        Booking::factory()->for($a)->create(['starts_at' => '2026-12-05 19:00', 'ends_at' => '2026-12-05 20:00', 'total_price' => 100000]);
        Booking::factory()->for($a)->create(['starts_at' => '2026-12-31 19:00', 'ends_at' => '2026-12-31 20:00', 'total_price' => 50000]); // hari terakhir, ikut
        Booking::factory()->for($b)->create(['starts_at' => '2026-12-06 19:00', 'ends_at' => '2026-12-06 20:00', 'total_price' => 300000]);
        Booking::factory()->for($b)->create(['starts_at' => '2027-01-01 19:00', 'ends_at' => '2027-01-01 20:00', 'total_price' => 999999]); // di luar rentang
        Booking::factory()->pending()->for($b)->create(['starts_at' => '2026-12-07 19:00', 'ends_at' => '2026-12-07 20:00', 'total_price' => 999999]); // belum lunas

        $this->getJson('/api/admin/report?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonPath('total_bookings', 3)
            ->assertJsonPath('total_revenue', 450000)
            ->assertJsonPath('per_court.0.court', 'B')
            ->assertJsonPath('per_court.0.revenue', 300000)
            ->assertJsonPath('per_court.1.revenue', 150000);

        $this->getJson('/api/admin/report?from=2026-12-31&to=2026-12-01')->assertUnprocessable();
    }
}
