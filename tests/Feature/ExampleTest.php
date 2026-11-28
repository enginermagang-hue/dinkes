<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_pengguna_terautentikasi_dapat_membuka_dashboard(): void
    {
        $pengguna = User::factory()->create();

        $this->actingAs($pengguna)->get('/')->assertOk();
    }
}
