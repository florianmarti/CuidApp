<?php

namespace Tests\Feature\Rondines;

use App\Models\PuntoControl;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PuntosControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function zona(): Zona
    {
        return Zona::create(['name' => 'Predio Glorieta', 'user_id' => User::factory()->create()->id]);
    }

    public function test_el_admin_crea_un_punto_desde_el_mapa(): void
    {
        $admin = User::factory()->admin()->create();
        $zona = $this->zona();

        $this->actingAs($admin)->get(route('admin.puntos.index', $zona))->assertOk()->assertSee('id="mapa-puntos"', false);
        $this->actingAs($admin)->get(route('admin.puntos.zonas'))->assertOk()->assertSee('Predio Glorieta');

        $this->actingAs($admin)->post(route('admin.puntos.store', $zona), [
            'nombre' => 'Portón norte', 'latitud' => 19.4236, 'longitud' => -99.1627,
            'radio_metros' => 30, 'frecuencia_minutos' => 45,
        ])->assertRedirect(route('admin.puntos.index', $zona));

        $punto = PuntoControl::sole();
        $this->assertSame(30, $punto->radio_metros);
        $this->assertTrue($punto->activo);
    }

    public function test_valida_radio_y_ubicacion(): void
    {
        $admin = User::factory()->admin()->create();
        $zona = $this->zona();

        $this->actingAs($admin)->post(route('admin.puntos.store', $zona), [
            'nombre' => 'Muy chico', 'radio_metros' => 3, 'frecuencia_minutos' => 60,
        ])->assertSessionHasErrors(['latitud', 'longitud', 'radio_metros']);
        $this->assertSame(0, PuntoControl::count());
    }

    public function test_desactivar_y_editar(): void
    {
        $admin = User::factory()->admin()->create();
        $punto = $this->zona()->puntosControl()->create(['nombre' => 'A', 'latitud' => 19.4, 'longitud' => -99.1, 'radio_metros' => 25, 'frecuencia_minutos' => 60]);

        $this->actingAs($admin)->post(route('admin.puntos.toggle', $punto))->assertRedirect();
        $this->assertFalse($punto->fresh()->activo);

        $this->actingAs($admin)->patch(route('admin.puntos.update', $punto), [
            'nombre' => 'Bodega', 'latitud' => 19.41, 'longitud' => -99.11, 'radio_metros' => 40, 'frecuencia_minutos' => 30,
        ])->assertRedirect();
        $this->assertSame('Bodega', $punto->fresh()->nombre);
    }

    public function test_un_vigilador_no_administra_puntos(): void
    {
        $guardia = User::factory()->vigiladorConExpediente()->create();
        $zona = $this->zona();

        $this->actingAs($guardia)->post(route('admin.puntos.store', $zona), [
            'nombre' => 'X', 'latitud' => 19.4, 'longitud' => -99.1, 'radio_metros' => 25, 'frecuencia_minutos' => 60,
        ])->assertRedirect('/dashboard');
        $this->assertSame(0, PuntoControl::count());
    }
}
