<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CrearAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_un_admin_nuevo_que_entra_al_panel(): void
    {
        $this->artisan('cuidapp:crear-admin', ['email' => 'Jefe@Ejemplo.com', '--nombre' => 'Jefe'])
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, no se ve al escribir)', 'una-clave-larga-123')
            ->expectsQuestion('Escríbela otra vez', 'una-clave-larga-123')
            ->assertSuccessful();

        $admin = User::where('email', 'jefe@ejemplo.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('una-clave-larga-123', $admin->password));

        $this->actingAs($admin)->get(route('admin.reportes.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.puntos.zonas'))->assertOk();
    }

    public function test_convierte_en_admin_una_cuenta_existente_solo_si_confirmas(): void
    {
        $usuario = User::factory()->create(['email' => 'vecino@ejemplo.com']);

        $this->artisan('cuidapp:crear-admin', ['email' => 'vecino@ejemplo.com'])
            ->expectsConfirmation('Ya existe una cuenta con vecino@ejemplo.com (rol: '.$usuario->role.'). ¿La convierto en administrador y le cambio la contraseña?', 'no')
            ->assertSuccessful();
        $this->assertNotSame('admin', $usuario->fresh()->role);

        $this->artisan('cuidapp:crear-admin', ['email' => 'vecino@ejemplo.com'])
            ->expectsConfirmation('Ya existe una cuenta con vecino@ejemplo.com (rol: '.$usuario->role.'). ¿La convierto en administrador y le cambio la contraseña?', 'yes')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, no se ve al escribir)', 'otra-clave-larga-456')
            ->expectsQuestion('Escríbela otra vez', 'otra-clave-larga-456')
            ->assertSuccessful();
        $this->assertSame('admin', $usuario->fresh()->role);
    }

    public function test_rechaza_claves_cortas_o_distintas(): void
    {
        $this->artisan('cuidapp:crear-admin', ['email' => 'a@ejemplo.com'])
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, no se ve al escribir)', 'corta')
            ->assertFailed();

        $this->artisan('cuidapp:crear-admin', ['email' => 'a@ejemplo.com'])
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, no se ve al escribir)', 'una-clave-larga-123')
            ->expectsQuestion('Escríbela otra vez', 'otra-cosa-distinta')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'a@ejemplo.com']);
    }
}
