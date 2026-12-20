<?php

namespace Tests\Feature;

use App\Models\Contrato;
use App\Models\Notification;
use App\Models\Turno;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuardiasAsignadosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin', 'is_confirmed' => true])->save();

        return $admin;
    }

    private function predio(string $nombre = 'Bodega Norte'): Zona
    {
        return Zona::create(['name' => $nombre, 'user_id' => User::factory()->create()->id]);
    }

    private function asignacion(Zona $zona, User $guardia, string $estado = 'active'): Contrato
    {
        return Contrato::create([
            'zona_id' => $zona->id,
            'vigilador_id' => $guardia->id,
            'type' => '24x24',
            'status' => $estado,
            'start_date' => now()->subDays(3),
            'end_date' => now()->addMonth(),
        ]);
    }

    private function turnoAbierto(Contrato $contrato): Turno
    {
        $turno = new Turno;
        $turno->forceFill([
            'zona_id' => $contrato->zona_id,
            'contrato_id' => $contrato->id,
            'vigilador_id' => $contrato->vigilador_id,
            'inicio_en' => now()->subHours(3),
            'relevo_programado_en' => now()->addHours(21),
        ])->save();

        return $turno;
    }

    public function test_la_pagina_se_llama_guardias_asignados(): void
    {
        $this->actingAs($this->admin())->get(route('admin.contratos'))
            ->assertOk()->assertSee('Guardias asignados')->assertSee('Asignar guardia')->assertSee('Historial');
    }

    public function test_el_admin_asigna_un_guardia_y_le_llega_la_oferta(): void
    {
        $admin = $this->admin();
        $zona = $this->predio();
        $guardia = User::factory()->vigiladorConExpediente()->create(['name' => 'Juan Guardia']);

        $this->actingAs($admin)->get(route('admin.contratos.create', ['zona' => $zona->id]))
            ->assertOk()->assertSee('Juan Guardia')->assertSee('Bodega Norte');

        $this->actingAs($admin)->post(route('admin.contratos.crear'), [
            'zona_id' => $zona->id,
            'vigilador_id' => $guardia->id,
            'type' => '24x24',
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addMonths(3)->format('Y-m-d'),
        ])->assertRedirect(route('admin.contratos'));

        $contrato = Contrato::where('zona_id', $zona->id)->sole();
        $this->assertSame('offered', $contrato->status);
        $this->assertSame($guardia->id, $contrato->vigilador_id);
        $this->assertTrue(Notification::where('user_id', $guardia->id)->where('message', 'like', '%Bodega Norte%')->exists());
    }

    public function test_asignar_usa_la_solicitud_que_ya_hizo_el_dueno(): void
    {
        $zona = $this->predio();
        $solicitud = Contrato::create(['zona_id' => $zona->id, 'type' => 'Diurno', 'status' => 'pending']);
        $guardia = User::factory()->vigiladorConExpediente()->create();

        $this->actingAs($this->admin())->post(route('admin.contratos.crear'), [
            'zona_id' => $zona->id, 'vigilador_id' => $guardia->id, 'type' => 'Diurno',
            'start_date' => now()->format('Y-m-d'), 'end_date' => now()->addMonth()->format('Y-m-d'),
        ]);

        $this->assertSame(1, Contrato::where('zona_id', $zona->id)->count());
        $this->assertSame('offered', $solicitud->refresh()->status);
    }

    public function test_no_asigna_un_tercer_guardia_ni_a_uno_que_ya_cuida_otro_predio(): void
    {
        $admin = $this->admin();
        $zona = $this->predio();
        $this->asignacion($zona, User::factory()->vigiladorConExpediente()->create());
        $this->asignacion($zona, User::factory()->vigiladorConExpediente()->create());
        $libre = User::factory()->vigiladorConExpediente()->create();

        $datos = fn (Zona $z, User $g) => [
            'zona_id' => $z->id, 'vigilador_id' => $g->id, 'type' => '24x24',
            'start_date' => now()->format('Y-m-d'), 'end_date' => now()->addMonth()->format('Y-m-d'),
        ];

        $this->actingAs($admin)->post(route('admin.contratos.crear'), $datos($zona, $libre))->assertSessionHas('error');

        $ocupado = User::factory()->vigiladorConExpediente()->create();
        $this->asignacion($this->predio('Otro'), $ocupado);
        $this->actingAs($admin)->post(route('admin.contratos.crear'), $datos($this->predio('Tercero'), $ocupado))->assertSessionHas('error');

        $this->assertSame(0, Contrato::where('status', 'offered')->count());
    }

    public function test_editar_una_asignacion_activa_cambia_fecha_y_tipo_y_avisa(): void
    {
        $zona = $this->predio();
        $guardia = User::factory()->vigiladorConExpediente()->create();
        $contrato = $this->asignacion($zona, $guardia);
        $inicio = $contrato->start_date->format('Y-m-d');
        $nuevoFin = now()->addMonths(6)->format('Y-m-d');

        $this->actingAs($this->admin())->get(route('admin.contratos.edit', $contrato))->assertOk()->assertSee('Terminar hoy');

        $this->actingAs($this->admin())->patch(route('admin.contratos.update', $contrato), [
            'type' => 'Nocturno', 'end_date' => $nuevoFin, 'start_date' => '2030-01-01',
        ])->assertRedirect(route('admin.contratos'));

        $contrato->refresh();
        $this->assertSame('Nocturno', $contrato->type);
        $this->assertSame($nuevoFin, $contrato->end_date->format('Y-m-d'));
        $this->assertSame($inicio, $contrato->start_date->format('Y-m-d'), 'el inicio de una asignación activa no cambia');
        $this->assertTrue(Notification::where('user_id', $guardia->id)->where('message', 'like', 'Cambió tu asignación%')->exists());
        $this->assertTrue(Notification::where('user_id', $zona->user_id)->where('message', 'like', 'Cambió la asignación%')->exists());
    }

    public function test_terminar_cierra_el_turno_guarda_el_motivo_y_avisa(): void
    {
        $admin = $this->admin();
        $zona = $this->predio();
        $guardia = User::factory()->vigiladorConExpediente()->create();
        $contrato = $this->asignacion($zona, $guardia);
        $turno = $this->turnoAbierto($contrato);

        $this->actingAs($admin)->post(route('admin.contratos.terminar', $contrato), ['motivo_fin' => ''])
            ->assertSessionHasErrors('motivo_fin');

        $this->actingAs($admin)->post(route('admin.contratos.terminar', $contrato), ['motivo_fin' => 'El cliente pidió cambio de guardia.'])
            ->assertRedirect(route('admin.contratos'));

        $contrato->refresh();
        $this->assertSame('finished', $contrato->status);
        $this->assertSame('El cliente pidió cambio de guardia.', $contrato->motivo_fin);
        $this->assertSame($admin->id, $contrato->terminado_por_id);
        $this->assertNotNull($turno->refresh()->fin_en);
        $this->assertSame('admin', $turno->motivo_fin);
        $this->assertTrue(Notification::where('user_id', $guardia->id)->where('message', 'like', '%terminó hoy%')->exists());
        $this->assertTrue(Notification::where('user_id', $zona->user_id)->where('message', 'like', '%ya no cuida%')->exists());

        $this->actingAs($admin)->get(route('admin.contratos'))->assertSee('El cliente pidió cambio de guardia.');
    }

    public function test_solo_se_borran_ofertas_y_solicitudes_sin_historial(): void
    {
        $admin = $this->admin();
        $zona = $this->predio();
        $guardia = User::factory()->vigiladorConExpediente()->create();

        $oferta = $this->asignacion($zona, $guardia, 'offered');
        $this->actingAs($admin)->delete(route('admin.contratos.destroy', $oferta))->assertRedirect(route('admin.contratos'));
        $this->assertModelMissing($oferta);
        $this->assertTrue(Notification::where('user_id', $guardia->id)->where('message', 'like', '%se canceló%')->exists());

        $solicitud = Contrato::create(['zona_id' => $zona->id, 'type' => 'Diurno', 'status' => 'pending']);
        $this->actingAs($admin)->delete(route('admin.contratos.destroy', $solicitud));
        $this->assertModelMissing($solicitud);
        $this->assertTrue(Notification::where('user_id', $zona->user_id)->where('message', 'like', '%cerró tu solicitud%')->exists());

        $activa = $this->asignacion($zona, $guardia);
        $this->actingAs($admin)->delete(route('admin.contratos.destroy', $activa))->assertSessionHas('error');
        $this->assertModelExists($activa);
    }

    public function test_un_no_admin_no_toca_las_asignaciones(): void
    {
        $guardia = User::factory()->vigiladorConExpediente()->create();
        $guardia->forceFill(['is_confirmed' => true])->save();
        $contrato = $this->asignacion($this->predio(), $guardia);

        $this->actingAs($guardia)->post(route('admin.contratos.terminar', $contrato), ['motivo_fin' => 'Me voy de aquí.'])
            ->assertRedirect('/dashboard');
        $this->assertSame('active', $contrato->refresh()->status);
    }
}
