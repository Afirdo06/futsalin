<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_membuat_customer_dan_mengembalikan_token(): void
    {
        $res = $this->postJson('/api/register', [
            'name' => 'Sari', 'email' => 'sari@example.com', 'password' => 'rahasia123',
        ]);

        $res->assertCreated()->assertJsonPath('user.role', 'customer')->assertJsonStructure(['token']);
        $this->assertDatabaseHas('users', ['email' => 'sari@example.com']);
        $this->assertNotSame('rahasia123', User::first()->password, 'kata sandi harus di-hash');
    }

    public function test_register_tidak_bisa_memilih_role_admin(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Licik', 'email' => 'licik@example.com', 'password' => 'rahasia123', 'role' => 'admin',
        ])->assertCreated()->assertJsonPath('user.role', 'customer');
    }

    public function test_register_menolak_data_tidak_valid(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->postJson('/api/register', ['name' => '', 'email' => 'ada@example.com', 'password' => 'pendek'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_login_berhasil_dan_gagal(): void
    {
        User::factory()->create(['email' => 'a@example.com', 'password' => 'benar-benar']);

        $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'benar-benar'])
            ->assertOk()->assertJsonStructure(['token', 'user']);

        // Email tak dikenal dan kata sandi salah harus memberi respons yang sama.
        $salah = $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'salah']);
        $takAda = $this->postJson('/api/login', ['email' => 'x@example.com', 'password' => 'salah']);
        $salah->assertUnauthorized();
        $takAda->assertUnauthorized();
        $this->assertSame($salah->json('message'), $takAda->json('message'));
    }

    public function test_login_dibatasi_setelah_terlalu_banyak_percobaan(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'x'])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'x'])->assertStatus(429);
    }

    public function test_endpoint_butuh_login(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/courts')->assertUnauthorized();
        $this->getJson('/api/bookings')->assertUnauthorized();
    }

    public function test_me_dan_logout(): void
    {
        $token = $this->postJson('/api/register', [
            'name' => 'Sari', 'email' => 'sari@example.com', 'password' => 'rahasia123',
        ])->json('token');

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('email', 'sari@example.com');
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
