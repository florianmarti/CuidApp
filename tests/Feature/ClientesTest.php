<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\ContratoServicio;
use App\Models\Notification;
use App\Models\SolicitudDemo;
use App\Models\Turno;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientesTest extends TestCase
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

    private function contratoDe(Cliente $cliente, array $zonas, string $estado = 'activo'): ContratoServicio
    {
        $contrato = $cliente->contratosServicio()->create([
            'modalidad' => '24x24', 'inicio' => now()->subMonth(), 'cuota_mensual' => 18000, 'estado' => $estado,
        ]);
        $contrato->zonas()->sync(collect($zonas)->pluck('id'));

        return $contrato;
    }

    public function test_el_admin_crea_un_cliente_y_lo_ve_en_la_lista(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.clientes.index'))->assertOk()->assertSee('Nuevo cliente');

        $this->actingAs($admin)->post(route('admin.clientes.store'), [
            'nombre' => 'Laura Méndez', 'empresa' => 'Bodegas del Norte', 'telefono' => '55 1234 5678', 'correo' => 'laura@example.com',
        ])->assertRedirect();

        $cliente = Cliente::sole();
        $this->assertSame('+525512345678', $cliente->telefono);
        $this->actingAs($admin)->get(route('admin.clientes.index'))->assertSee('Laura Méndez')->assertSee('Sin contrato vigente');
    }

    public function test_convertir_una_solicitud_de_demo_en_cliente(): void
    {
        $admin = $this->admin();
        $solicitud = SolicitudDemo::create([
            'nombre' => 'Rogelio Paz', 'empresa' => 'Plaza Sur', 'perfil' => 'dueno_predio', 'telefono' => '+525587654321', 'email' => 'rogelio@example.com', 'mensaje' => 'Tengo dos accesos.',
        ]);

        $this->actingAs($admin)->get(route('admin.solicitudes.index'))->assertSee('Convertir en cliente');
        $this->actingAs($admin)->get(route('admin.clientes.create', ['solicitud' => $solicitud->id]))
            ->assertOk()->assertSee('Rogelio Paz')->assertSee('Plaza Sur')->assertSee('rogelio@example.com');

        $this->actingAs($admin)->post(route('admin.clientes.store'), [
            'nombre' => 'Rogelio Paz', 'empresa' => 'Plaza Sur', 'telefono' => '55 8765 4321', 'solicitud_demo_id' => $solicitud->id,
        ]);

        $this->assertSame($solicitud->id, Cliente::sole()->solicitud_demo_id);
        $this->assertTrue($solicitud->refresh()->atendida);
        $this->actingAs($admin)->get(route('admin.solicitudes.index'))->assertSee('Ver cliente');

        // Una segunda conversión de la misma solicitud lleva a su ficha.
        $this->actingAs($admin)->get(route('admin.clientes.create', ['solicitud' => $solicitud->id]))
            ->assertRedirect(route('admin.clientes.show', Cliente::sole()));
    }

    public function test_contrato_de_servicio_con_predios_y_asignar_guardias(): void
    {
        $admin = $this->admin();
        $cliente = Cliente::create(['nombre' => 'Laura Méndez']);
        $zona = $this->predio();

        $this->actingAs($admin)->get(route('admin.contratos-servicio.create', $cliente))->assertOk()->assertSee('Bodega Norte');

        $this->actingAs($admin)->post(route('admin.contratos-servicio.store', $cliente), [
            'modalidad' => '24x24', 'inicio' => now()->format('Y-m-d'), 'cuota_mensual' => '18000', 'zonas' => [$zona->id],
        ])->assertRedirect(route('admin.clientes.show', $cliente));

        $contrato = ContratoServicio::sole();
        $this->assertSame('activo', $contrato->estado);
        $this->assertSame([$zona->id], $contrato->zonas->pluck('id')->all());

        $this->actingAs($admin)->get(route('admin.clientes.show', $cliente))
            ->assertOk()->assertSee('0 de 2 guardias')->assertSee('Asignar guardia')
            ->assertSee(route('admin.contratos.create', ['zona' => $zona->id]), false)
            ->assertSee('$18,000.00');
    }

    public function test_un_predio_no_entra_en_dos_contratos_vigentes(): void
    {
        $admin = $this->admin();
        $zona = $this->predio();
        $this->contratoDe(Cliente::create(['nombre' => 'Primero']), [$zona]);
        $otro = Cliente::create(['nombre' => 'Segundo']);

        $this->actingAs($admin)->post(route('admin.contratos-servicio.store', $otro), [
            'modalidad' => 'Diurno', 'inicio' => now()->format('Y-m-d'), 'zonas' => [$zona->id],
        ])->assertSessionHasErrors('zonas');

        $this->assertSame(1, ContratoServicio::count());
    }

    public function test_editar_y_pausar_el_contrato(): void
    {
        $admin = $this->admin();
        $zona = $this->predio();
        $contrato = $this->contratoDe(Cliente::create(['nombre' => 'Laura']), [$zona]);

        $this->actingAs($admin)->get(route('admin.contratos-servicio.edit', $contrato))
            ->assertOk()->assertSee('Bodega Norte')->assertDontSee('Ya está en el contrato de');

        $this->actingAs($admin)->patch(route('admin.contratos-servicio.update', $contrato), [
            'modalidad' => 'Nocturno', 'inicio' => $contrato->inicio->format('Y-m-d'), 'cuota_mensual' => '9500', 'estado' => 'pausado', 'zonas' => [$zona->id],
        ])->assertRedirect();

        $contrato->refresh();
        $this->assertSame('pausado', $contrato->estado);
        $this->assertSame('Nocturno', $contrato->modalidad);
        $this->assertSame('9500.00', $contrato->cuota_mensual);
    }

    public function test_terminar_el_contrato_termina_a_los_guardias_de_sus_predios(): void
    {
        $admin = $this->admin();
        $zona = $this->predio();
        $cliente = Cliente::create(['nombre' => 'Laura']);
        $contrato = $this->contratoDe($cliente, [$zona]);

        $guardia = User::factory()->vigiladorConExpediente()->create();
        $asignacion = Contrato::create([
            'zona_id' => $zona->id, 'vigilador_id' => $guardia->id, 'type' => '24x24', 'status' => 'active',
            'start_date' => now()->subDays(5), 'end_date' => now()->addMonth(),
        ]);
        $turno = new Turno;
        $turno->forceFill([
            'zona_id' => $zona->id, 'contrato_id' => $asignacion->id, 'vigilador_id' => $guardia->id,
            'inicio_en' => now()->subHours(2), 'relevo_programado_en' => now()->addHours(22),
        ])->save();

        $otroGuardia = User::factory()->vigiladorConExpediente()->create();
        $oferta = Contrato::create([
            'zona_id' => $zona->id, 'vigilador_id' => $otroGuardia->id, 'type' => '24x24', 'status' => 'offered',
            'start_date' => now()->addDay(), 'end_date' => now()->addMonth(),
        ]);

        $this->actingAs($admin)->post(route('admin.contratos-servicio.terminar', $contrato), ['motivo_fin' => 'El cliente cerró la bodega.'])
            ->assertRedirect(route('admin.clientes.show', $cliente));

        $contrato->refresh();
        $this->assertSame('terminado', $contrato->estado);
        $this->assertSame('El cliente cerró la bodega.', $contrato->motivo_fin);
        $this->assertSame('finished', $asignacion->refresh()->status);
        $this->assertNotNull($turno->refresh()->fin_en);
        $this->assertModelMissing($oferta);
        $this->assertTrue(Notification::where('user_id', $guardia->id)->where('message', 'like', '%terminó hoy%')->exists());
        $this->assertTrue(Notification::where('user_id', $otroGuardia->id)->where('message', 'like', '%se canceló%')->exists());

        $this->actingAs($admin)->get(route('admin.clientes.show', $cliente))
            ->assertSee('Contratos terminados')->assertSee('El cliente cerró la bodega.')->assertSee('Agregar contrato de servicio');
    }

    public function test_no_se_borra_un_cliente_con_contratos(): void
    {
        $admin = $this->admin();
        $cliente = Cliente::create(['nombre' => 'Laura']);
        $this->contratoDe($cliente, [$this->predio()]);

        $this->actingAs($admin)->delete(route('admin.clientes.destroy', $cliente))->assertSessionHas('error');
        $this->assertModelExists($cliente);

        $sinContrato = Cliente::create(['nombre' => 'Prueba']);
        $this->actingAs($admin)->delete(route('admin.clientes.destroy', $sinContrato));
        $this->assertModelMissing($sinContrato);
    }

    public function test_solo_el_admin_ve_los_clientes(): void
    {
        $vecino = User::factory()->create();
        $vecino->forceFill(['role' => 'user', 'is_confirmed' => true])->save();

        $this->actingAs($vecino)->get(route('admin.clientes.index'))->assertRedirect('/dashboard');
        $this->actingAs($vecino)->post(route('admin.clientes.store'), ['nombre' => 'X'])->assertRedirect('/dashboard');
        $this->assertSame(0, Cliente::count());
    }
}
