<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_admin_ve_resumen_y_accesos_y_el_logo_va_chico(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin', 'is_confirmed' => true])->save();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rondines (7 días)')
            ->assertSee('Ver reportes')
            ->assertSee('h-9 w-auto', false)
            ->assertDontSee('w-100 h-100', false);
    }
}
