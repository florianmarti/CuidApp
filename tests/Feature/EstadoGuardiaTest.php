<?php

namespace Tests\Feature;

use App\Models\Contrato;
use App\Models\Notification;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstadoGuardiaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin', 'is_confirmed' => true])->save();

        return $admin;
    }

    /** @return array{admin: User, dueno: User, guardia: User, zona: Zona, contrato: Contrato} */
    private function escenario(): array
    {
        $admin = $this->admin();
        $dueno = User::factory()->create();
        $guardia = User::factory()->vigiladorConExpediente()->create(['name' => 'Pedro Guardia']);
        $zona = Zona::create(['name' => 'Bodega Norte', 'user_id' => $dueno->id]);
        $contrato = Contrato::create([
            'zona_id' => $zona->id,
            'vigilador_id' => $guardia->id,
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonth(),
            'type' => 'Diurno',
            'status' => 'active',
            'is_working' => true,
        ]);

        return compact('admin', 'dueno', 'guardia', 'zona', 'contrato');
    }

    public function test_suspender_se_ve_en_todo_el_panel_y_corta_el_turno(): void
    {
        $e = $this->escenario();

        $this->actingAs($e['admin'])->post(route('admin.vigilador.toggle', $e['guardia']->id))
            ->assertRedirect(route('admin.vigiladores'));

        $e['guardia']->refresh();
        $this->assertSame('suspendido', $e['guardia']->estadoGuardia());
        $this->assertFalse($e['contrato']->fresh()->is_working);
        $this->assertSame('active', $e['contrato']->fresh()->status);

        $this->actingAs($e['admin'])->get(route('admin.vigiladores'))
            ->assertOk()->assertSee('Suspendido')->assertSee('Reactivar')->assertSee('Bodega Norte');
        $this->actingAs($e['admin'])->get(route('admin.contratos'))
            ->assertOk()->assertSee('No puede registrar rondines en este predio.');
        $this->actingAs($e['admin'])->get(route('admin.puntos.zonas'))
            ->assertOk()->assertSee('Pedro Guardia')->assertSee('Suspendido');
        $this->actingAs($e['admin'])->get('/dashboard')
            ->assertOk()->assertSee('Guardias suspendidos o de baja');

        $this->assertSame(0, User::guardiasActivos()->count());
    }

    public function test_el_guardia_suspendido_no_entra_a_mi_turno(): void
    {
        $e = $this->escenario();
        $e['guardia']->forceFill(['is_suspended' => true])->save();

        $this->actingAs($e['guardia'])->get('/mi-turno')->assertRedirect('/login');
    }

    public function test_dar_de_baja_termina_el_contrato_y_avisa_al_dueno(): void
    {
        $e = $this->escenario();
        $oferta = Contrato::create([
            'zona_id' => $e['zona']->id,
            'vigilador_id' => $e['guardia']->id,
            'start_date' => now()->addWeek(),
            'type' => 'Nocturno',
            'status' => 'offered',
        ]);

        $this->actingAs($e['admin'])->post(route('admin.vigilador.inactivate', $e['guardia']->id))
            ->assertRedirect(route('admin.vigiladores'))
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'Se terminó su contrato en 1 predio'));

        $this->assertSame('inactivo', $e['guardia']->fresh()->estadoGuardia());
        $this->assertSame('finished', $e['contrato']->fresh()->status);
        $this->assertSame('pending', $oferta->fresh()->status);
        $this->assertNull($oferta->fresh()->vigilador_id);
        $this->assertTrue(Notification::where('user_id', $e['dueno']->id)->where('message', 'like', '%ya no cuida Bodega Norte%')->exists());

        $this->actingAs($e['admin'])->get(route('admin.puntos.zonas'))->assertOk()->assertSee('Sin guardia');
    }

    public function test_reactivar_lo_deja_activo(): void
    {
        $e = $this->escenario();
        $e['guardia']->forceFill(['is_suspended' => true])->save();

        $this->actingAs($e['admin'])->post(route('admin.vigilador.toggle', $e['guardia']->id));

        $this->assertTrue($e['guardia']->fresh()->estaActivo());
        $this->assertSame(1, User::guardiasActivos()->count());
    }
}
