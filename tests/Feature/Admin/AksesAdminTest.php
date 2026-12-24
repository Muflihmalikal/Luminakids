<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AksesAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_hanya_admin_yang_bisa_membuka_kategori(): void
    {
        foreach (['admin' => 200, 'peserta' => 403] as $peran => $status) {
            $user = User::factory()->create();
            $user->peran()->create(['peran' => $peran]);

            $this->actingAs($user)->get('/admin/kategori')->assertStatus($status);
        }
    }
}