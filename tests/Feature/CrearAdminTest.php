<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Console\Commands\CrearAdmin;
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
            ->expectsQuestion('Escríbela otra vez', 'corta')
            ->assertFailed();

        $this->artisan('cuidapp:crear-admin', ['email' => 'a@ejemplo.com'])
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, no se ve al escribir)', 'una-clave-larga-123')
            ->expectsQuestion('Escríbela otra vez', 'otra-cosa-distinta')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'a@ejemplo.com']);
    }

    public function test_a_un_admin_existente_solo_le_cambia_la_contrasena(): void
    {
        $admin = User::factory()->create(['email' => 'jefe@ejemplo.com']);
        $admin->forceFill(['role' => 'admin'])->save();

        $this->artisan('cuidapp:crear-admin', ['email' => 'jefe@ejemplo.com'])
            ->expectsConfirmation('jefe@ejemplo.com ya es administrador. ¿Le cambio la contraseña?', 'yes')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, no se ve al escribir)', 'clave-nueva-789012')
            ->expectsQuestion('Escríbela otra vez', 'clave-nueva-789012')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('clave-nueva-789012', $admin->fresh()->password));
    }

    public function test_lee_la_contrasena_de_la_entrada_sin_mostrarla(): void
    {
        $archivo = tempnam(sys_get_temp_dir(), 'clave');
        file_put_contents($archivo, "clave-por-tuberia-123\n");
        CrearAdmin::$entrada = $archivo;

        try {
            $this->artisan('cuidapp:crear-admin', ['email' => 'nuevo@ejemplo.com', '--clave-stdin' => true])
                ->doesntExpectOutputToContain('clave-por-tuberia-123')
                ->assertSuccessful();
            $this->assertTrue(Hash::check('clave-por-tuberia-123', User::where('email', 'nuevo@ejemplo.com')->value('password')));

            // Una cuenta existente solo se cambia con --si.
            $this->artisan('cuidapp:crear-admin', ['email' => 'nuevo@ejemplo.com', '--clave-stdin' => true])->assertFailed();
            $this->artisan('cuidapp:crear-admin', ['email' => 'nuevo@ejemplo.com', '--clave-stdin' => true, '--si' => true])->assertSuccessful();
        } finally {
            CrearAdmin::$entrada = 'php://stdin';
            @unlink($archivo);
        }
    }
}
