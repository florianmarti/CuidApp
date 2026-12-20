<?php

namespace Tests\Feature\Turnos;

use App\Models\Contrato;
use App\Models\Notification;
use App\Models\Relevo;
use App\Models\Rondin;
use App\Models\Turno;
use App\Models\User;
use App\Models\Zona;
use App\Services\Turnos\ControlDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Turnos 24x24 con relevo cara a cara.
 * Horas en UTC: 13:00 UTC = 07:00 en Ciudad de México.
 */
class TurnoTest extends TestCase
{
    use RefreshDatabase;

    private Zona $zona;

    private User $admin;

    private User $juan;

    private User $pedro;

    private Contrato $contratoJuan;

    private Contrato $contratoPedro;

    private const LAT = 19.4236;

    private const LNG = -99.1627;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutVite();
        Carbon::setTestNow('2026-12-20 12:55:00'); // 06:55 en CDMX

        $this->admin = User::factory()->admin()->create();
        $dueno = User::factory()->create();
        $this->zona = Zona::create(['name' => 'Predio Norte', 'user_id' => $dueno->id, 'hora_relevo' => '07:00']);
        $this->zona->puntosControl()->create([
            'nombre' => 'Portón', 'latitud' => self::LAT, 'longitud' => self::LNG,
            'radio_metros' => 25, 'frecuencia_minutos' => 60, 'activo' => true,
        ]);

        $this->juan = User::factory()->vigiladorConExpediente()->create(['name' => 'Juan Pérez']);
        $this->pedro = User::factory()->vigiladorConExpediente()->create(['name' => 'Pedro López']);
        $this->contratoJuan = $this->contrato($this->juan);
        $this->contratoPedro = $this->contrato($this->pedro);
    }

    private function contrato(User $guardia): Contrato
    {
        return Contrato::create([
            'zona_id' => $this->zona->id,
            'vigilador_id' => $guardia->id,
            'start_date' => now()->subDays(5),
            'end_date' => now()->addDays(30),
            'type' => '24x24',
            'status' => 'active',
        ]);
    }

    private function ubicacion(float $metros = 5, float $precision = 10): array
    {
        return ['latitud' => self::LAT + $metros / 111195, 'longitud' => self::LNG, 'precision' => $precision];
    }

    private function llegada(User $guardia, Contrato $contrato, float $metros = 5, float $precision = 10)
    {
        return $this->actingAs($guardia)->postJson(route('mi-turno.llegada', $contrato), $this->ubicacion($metros, $precision));
    }

    private function entregar(User $guardia, float $metros = 5, bool $novedades = false, ?string $texto = null, bool $conFoto = false)
    {
        $datos = $this->ubicacion($metros) + ['con_novedades' => $novedades ? 1 : 0, 'texto' => $texto];
        if ($conFoto) {
            $datos['foto'] = $this->foto();
        }

        return $this->actingAs($guardia)->postJson(route('mi-turno.entregar'), $datos);
    }

    private function aceptar(User $guardia, float $metros = 5)
    {
        return $this->actingAs($guardia)->postJson(route('mi-turno.aceptar'), $this->ubicacion($metros));
    }

    /** Relevo completo: llega, entrega sin novedades y acepta. */
    private function relevoCompleto(User $saliente, User $entrante, Contrato $contratoEntrante): void
    {
        $this->llegada($entrante, $contratoEntrante)->assertCreated();
        $this->entregar($saliente)->assertCreated();
        $this->aceptar($entrante)->assertCreated();
    }

    private function foto(): UploadedFile
    {
        $img = imagecreatetruecolor(400, 300);
        imagefill($img, 0, 0, imagecolorallocate($img, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        $ruta = tempnam(sys_get_temp_dir(), 'f').'.jpg';
        imagejpeg($img, $ruta);

        return new UploadedFile($ruta, 'foto.jpg', 'image/jpeg', null, true);
    }

    public function test_primera_entrada_en_el_punto_abre_el_turno_y_avisa_al_admin_y_al_dueno(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated()
            ->assertJsonPath('mensaje', fn ($m) => str_contains($m, 'Entrada registrada a las 06:55'));

        $turno = Turno::sole();
        $this->assertTrue($turno->abierto());
        $this->assertSame($this->juan->id, $turno->vigilador_id);
        // Entró 5 min antes de las 07:00: su relevo es mañana a las 07:00, no hoy.
        $this->assertSame('2026-12-21 13:00:00', $turno->relevo_programado_en->utc()->format('Y-m-d H:i:s'));
        $this->assertTrue($this->contratoJuan->fresh()->is_working);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->admin->id]);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->zona->user_id]);
    }

    public function test_no_entra_lejos_del_punto_ni_con_gps_impreciso(): void
    {
        $this->llegada($this->juan, $this->contratoJuan, metros: 200)->assertUnprocessable()->assertJsonValidationErrors('distancia');
        $this->llegada($this->juan, $this->contratoJuan, precision: 80)->assertUnprocessable()->assertJsonValidationErrors('precision');
        $this->assertSame(0, Turno::count());
    }

    public function test_sin_puntos_activos_no_hay_entrada(): void
    {
        $this->zona->puntosControl()->update(['activo' => false]);
        $this->llegada($this->juan, $this->contratoJuan)->assertUnprocessable()->assertJsonValidationErrors('ubicacion');
    }

    public function test_solo_el_guardia_del_contrato_vigente_puede_marcar(): void
    {
        $this->llegada($this->pedro, $this->contratoJuan)->assertForbidden();

        $this->contratoJuan->update(['end_date' => now()->subDay()]);
        $this->llegada($this->juan, $this->contratoJuan)->assertForbidden();
    }

    public function test_el_guardia_no_puede_cerrar_su_propio_turno(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();

        // El switch viejo ya no cambia nada.
        $this->actingAs($this->juan)->post(route('vigilador.toggle-working', $this->contratoJuan))->assertRedirect(route('mi-turno'));
        // Entregar sin que llegue el relevo tampoco.
        $this->entregar($this->juan)->assertUnprocessable()->assertJsonValidationErrors('turno');
        // Volver a marcar entrada tampoco.
        $this->llegada($this->juan, $this->contratoJuan)->assertUnprocessable();

        $this->assertTrue(Turno::sole()->abierto());
        $this->assertTrue($this->contratoJuan->fresh()->is_working);
    }

    public function test_el_admin_cierra_un_turno_con_motivo(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();
        $turno = Turno::sole();

        $this->actingAs($this->juan)->post(route('admin.turnos.cerrar', $turno), ['nota' => 'x'])->assertRedirect();
        $this->assertTrue($turno->fresh()->abierto(), 'Un guardia no entra a rutas de admin.');

        $this->actingAs($this->admin)->post(route('admin.turnos.cerrar', $turno), [])->assertSessionHasErrors('nota');
        $this->actingAs($this->admin)->post(route('admin.turnos.cerrar', $turno), ['nota' => 'Se fue al hospital'])->assertRedirect();

        $turno->refresh();
        $this->assertFalse($turno->abierto());
        $this->assertSame('admin', $turno->motivo_fin);
        $this->assertSame($this->admin->id, $turno->cerrado_por_id);
        $this->assertFalse($this->contratoJuan->fresh()->is_working);

        // Con el predio vacío, Pedro entra como primera entrada.
        $this->llegada($this->pedro, $this->contratoPedro)->assertCreated()->assertJsonPath('mensaje', fn ($m) => str_contains($m, 'Entrada registrada'));
    }

    public function test_suspender_al_guardia_cierra_su_turno(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();
        $this->actingAs($this->admin)->post(route('admin.vigilador.toggle', $this->juan->id))->assertRedirect();

        $this->assertFalse(Turno::sole()->abierto());
        $this->assertSame('Guardia suspendido.', Turno::sole()->nota_cierre);
    }

    public function test_rondin_solo_con_turno_abierto_e_incidente_siempre(): void
    {
        $punto = $this->zona->puntosControl()->first();
        $datos = ['latitud' => self::LAT, 'longitud' => self::LNG, 'precision' => 10];

        $this->actingAs($this->juan)->postJson(route('mi-turno.rondines.store', $punto), $datos + ['foto' => $this->foto()])
            ->assertUnprocessable()->assertJsonValidationErrors('turno');

        $this->actingAs($this->juan)->postJson(route('mi-turno.incidentes.store'), $datos + [
            'zona_id' => $this->zona->id, 'tipo' => array_key_first(\App\Models\Incidente::TIPOS), 'foto' => $this->foto(),
        ])->assertCreated();

        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();
        Carbon::setTestNow(now()->addMinutes(1));
        $this->actingAs($this->juan)->postJson(route('mi-turno.rondines.store', $punto), $datos + ['foto' => $this->foto()])->assertCreated();
        $this->assertSame(1, Rondin::count());
    }

    public function test_el_admin_cambia_la_hora_de_relevo_del_predio(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.predios.hora-relevo', $this->zona), ['hora_relevo' => '08:30'])->assertRedirect();
        $this->assertSame('08:30', $this->zona->fresh()->hora_relevo);
        $this->actingAs($this->admin)->patch(route('admin.predios.hora-relevo', $this->zona), ['hora_relevo' => 'mañana'])->assertSessionHasErrors('hora_relevo');
    }

    public function test_un_predio_acepta_un_segundo_guardia_para_el_relevo(): void
    {
        $zona = Zona::create(['name' => 'Bodega', 'user_id' => User::factory()->create()->id]);
        $guardia = User::factory()->vigiladorConExpediente()->create();
        Contrato::create(['zona_id' => $zona->id, 'vigilador_id' => $guardia->id, 'start_date' => now(), 'end_date' => now()->addMonth(), 'type' => '24x24', 'status' => 'active']);

        $this->actingAs($zona->user)->post(route('zonas.contract.store'), ['type' => '24x24'])->assertRedirect();
        $this->assertSame(1, $zona->contratos()->where('status', 'pending')->count());

        // Una sola solicitud en curso a la vez.
        $this->actingAs($zona->user)->post(route('zonas.contract.store'), ['type' => '24x24'])->assertSessionHas('error');
    }

    public function test_entrega_con_reporte_y_aceptacion_pasa_el_turno_y_mide_el_retraso_desde_la_llegada(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();

        // Al día siguiente Pedro llega 12 minutos tarde.
        Carbon::setTestNow('2026-12-21 13:12:00');
        $this->llegada($this->pedro, $this->contratoPedro)->assertCreated();
        $relevo = Relevo::sole();
        $this->assertSame('esperando_reporte', $relevo->estado);

        // Con novedades hay que escribirlas.
        Carbon::setTestNow('2026-12-21 13:20:00');
        $this->entregar($this->juan, novedades: true)->assertUnprocessable()->assertJsonValidationErrors('texto');
        $this->entregar($this->juan, novedades: true, texto: 'Foco de la bodega fundido.', conFoto: true)->assertCreated();

        $relevo->refresh();
        $this->assertSame('esperando_aceptacion', $relevo->estado);
        $this->assertTrue($relevo->reporte_con_novedades);
        Storage::disk('local')->assertExists($relevo->reporte_foto_path);
        $this->assertTrue(Turno::where('vigilador_id', $this->juan->id)->sole()->abierto(), 'Juan sigue a cargo hasta que Pedro acepte.');

        // Aceptar lejos del punto no cuenta.
        Carbon::setTestNow('2026-12-21 13:30:00');
        $this->aceptar($this->pedro, metros: 300)->assertUnprocessable()->assertJsonValidationErrors('distancia');
        $this->aceptar($this->pedro)->assertCreated();

        $relevo->refresh();
        $this->assertSame('hecho', $relevo->estado);
        $this->assertTrue($relevo->confirmado_por_saliente);
        $this->assertNotNull($relevo->aceptado_en);
        $this->assertSame(12, $relevo->diferencia_min, 'El retraso se mide desde la llegada, no desde la aceptación.');
        $this->assertSame('2026-12-21 13:30:00', $relevo->realizado_en->utc()->format('Y-m-d H:i:s'));

        $turnoJuan = Turno::where('vigilador_id', $this->juan->id)->sole();
        $this->assertFalse($turnoJuan->abierto());
        $this->assertSame('relevo', $turnoJuan->motivo_fin);
        $this->assertTrue(Turno::where('vigilador_id', $this->pedro->id)->sole()->abierto());
        $this->assertFalse($this->contratoJuan->fresh()->is_working);
        $this->assertTrue($this->contratoPedro->fresh()->is_working);
        $this->assertTrue(Notification::where('user_id', $this->juan->id)->where('message', 'like', 'Pedro López recibió el turno%')->exists());

        // La foto del reporte: la ven los dos guardias y el admin, nadie más.
        $this->actingAs($this->pedro)->get(route('relevos.foto', $relevo))->assertOk();
        $this->actingAs($this->admin)->get(route('relevos.foto', $relevo))->assertOk();
        $this->actingAs(User::factory()->vigiladorConExpediente()->create())->get(route('relevos.foto', $relevo))->assertForbidden();
    }

    public function test_entregar_lejos_del_punto_o_sin_relevo_no_cuenta(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();
        $this->entregar($this->juan)->assertUnprocessable()->assertJsonValidationErrors('turno');

        $this->llegada($this->pedro, $this->contratoPedro)->assertCreated();
        $this->entregar($this->juan, metros: 300)->assertUnprocessable()->assertJsonValidationErrors('distancia');
        $this->assertSame('esperando_reporte', Relevo::sole()->estado);
    }

    public function test_si_no_acepta_decide_el_admin_y_puede_pedir_otro_reporte(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();
        $this->llegada($this->pedro, $this->contratoPedro)->assertCreated();
        $this->entregar($this->juan)->assertCreated();

        $this->actingAs($this->pedro)->post(route('mi-turno.rechazar'), [])->assertSessionHasErrors('motivo');
        $this->actingAs($this->pedro)->post(route('mi-turno.rechazar'), ['motivo' => 'La bodega está abierta.'])->assertRedirect(route('mi-turno'));

        $relevo = Relevo::sole();
        $this->assertSame('rechazado', $relevo->estado);
        $this->assertTrue(Turno::where('vigilador_id', $this->juan->id)->sole()->abierto(), 'Juan sigue a cargo.');
        $this->assertTrue(Notification::where('user_id', $this->admin->id)->where('message', 'like', '%no aceptó la entrega%')->exists());
        $this->assertTrue(Notification::where('user_id', $this->zona->user_id)->where('message', 'like', '%no aceptó la entrega%')->exists());

        // Un guardia no decide por el admin.
        $this->actingAs($this->pedro)->post(route('admin.relevos.autorizar', $relevo), ['nota' => 'yo'])->assertRedirect();
        $this->assertSame('rechazado', $relevo->fresh()->estado);

        // El admin pide otro reporte; Juan corrige y Pedro acepta.
        $this->actingAs($this->admin)->post(route('admin.relevos.pedir-reporte', $relevo), ['nota' => 'Anota la bodega abierta.'])->assertRedirect();
        $this->assertSame('esperando_reporte', $relevo->fresh()->estado);
        $this->entregar($this->juan, novedades: true, texto: 'Bodega abierta, ya cerrada con candado.')->assertCreated();
        $this->aceptar($this->pedro)->assertCreated();
        $this->assertSame('hecho', $relevo->fresh()->estado);
        $this->assertNull($relevo->fresh()->autorizado_por_id);
    }

    public function test_el_admin_autoriza_una_entrega_rechazada(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();
        $this->llegada($this->pedro, $this->contratoPedro)->assertCreated();
        $this->entregar($this->juan)->assertCreated();
        $this->actingAs($this->pedro)->postJson(route('mi-turno.rechazar'), ['motivo' => 'No coincide.'])->assertCreated();
        $relevo = Relevo::sole();

        $this->actingAs($this->admin)->post(route('admin.relevos.autorizar', $relevo), [])->assertSessionHasErrors('nota');
        $this->actingAs($this->admin)->post(route('admin.relevos.autorizar', $relevo), ['nota' => 'Lo revisé por teléfono.'])->assertRedirect();

        $relevo->refresh();
        $this->assertSame('hecho', $relevo->estado);
        $this->assertSame($this->admin->id, $relevo->autorizado_por_id);
        $this->assertTrue(Turno::where('vigilador_id', $this->pedro->id)->sole()->abierto());
    }

    public function test_sin_reporte_no_hay_cambio_automatico_avisa_y_se_recibe_con_autorizacion(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();
        Carbon::setTestNow('2026-12-21 12:50:00'); // Pedro llega 10 min antes
        $this->llegada($this->pedro, $this->contratoPedro)->assertCreated();

        $sinReporte = fn () => $this->actingAs($this->pedro)->postJson(route('mi-turno.sin-reporte'), $this->ubicacion() + ['con_novedades' => 0]);

        Carbon::setTestNow('2026-12-21 13:00:00');
        $sinReporte()->assertUnprocessable()->assertJsonValidationErrors('turno');
        $this->artisan('turnos:revisar')->assertSuccessful();
        $this->assertSame(0, Notification::where('message', 'like', '%no ha entregado su reporte%')->count());

        Carbon::setTestNow('2026-12-21 13:30:00');
        $this->artisan('turnos:revisar');
        $this->artisan('turnos:revisar');
        $this->assertSame(1, Notification::where('user_id', $this->admin->id)->where('message', 'like', '%no ha entregado su reporte%')->count());
        $this->assertSame('esperando_reporte', Relevo::sole()->estado, 'No hay cambio automático.');
        $this->assertTrue(Turno::where('vigilador_id', $this->juan->id)->sole()->abierto());

        $sinReporte()->assertCreated();
        $relevo = Relevo::sole();
        $this->assertSame('pide_autorizacion', $relevo->estado);
        $this->assertSame($this->pedro->id, $relevo->reporte_por_id);
        $this->assertTrue(Turno::where('vigilador_id', $this->juan->id)->sole()->abierto(), 'Juan sigue a cargo hasta que el admin autorice.');

        $this->actingAs($this->admin)->post(route('admin.relevos.autorizar', $relevo), ['nota' => 'Juan se quedó sin batería.'])->assertRedirect();
        $relevo->refresh();
        $this->assertSame('hecho', $relevo->estado);
        $this->assertFalse($relevo->confirmado_por_saliente);
        $this->assertSame(-10, $relevo->diferencia_min);
    }

    public function test_relevo_atrasado_avisa_a_los_15_minutos_y_a_las_2_horas_una_sola_vez(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();

        Carbon::setTestNow('2026-12-21 13:10:00');
        $this->artisan('turnos:revisar');
        $this->assertSame(0, Notification::where('message', 'like', '%no ha llegado%')->count());

        Carbon::setTestNow('2026-12-21 13:16:00');
        $this->artisan('turnos:revisar');
        $this->artisan('turnos:revisar');
        $avisosAdmin = fn () => Notification::where('user_id', $this->admin->id)->where('message', 'like', '%no ha llegado%')->count();
        $this->assertSame(1, $avisosAdmin());
        $this->assertTrue(Notification::where('user_id', $this->zona->user_id)->where('message', 'like', '%no ha llegado%')->exists());

        Carbon::setTestNow('2026-12-21 15:01:00');
        $this->artisan('turnos:revisar');
        $this->artisan('turnos:revisar');
        $this->assertSame(2, $avisosAdmin());

        // Sin cierre automático: Juan sigue en la zona.
        $this->assertTrue(Turno::sole()->abierto());
    }

    public function test_el_balance_del_mes_es_justo_para_el_puntual_y_el_que_llega_tarde(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();
        Carbon::setTestNow('2026-12-21 13:40:00'); // Pedro, 40 min tarde
        $this->relevoCompleto($this->juan, $this->pedro, $this->contratoPedro);

        Carbon::setTestNow('2026-12-22 12:55:00'); // Juan, 5 min antes
        $this->relevoCompleto($this->pedro, $this->juan, $this->contratoJuan);

        $balance = app(ControlDeTurnos::class)->balanceDelMes(CarbonImmutable::parse('2026-12-15'))->keyBy(fn ($f) => $f['guardia']->id);

        // Juan se quedó 40 min de más esperando a Pedro y luego llegó 5 min
        // antes a relevarlo: 45 min a su favor. Pedro, lo contrario.
        $this->assertSame(45, $balance[$this->juan->id]['balance']);
        $this->assertSame(0, $balance[$this->juan->id]['minutos_tarde']);
        $this->assertSame(-45, $balance[$this->pedro->id]['balance']);
        $this->assertSame(40, $balance[$this->pedro->id]['minutos_tarde']);
    }

    public function test_un_relevo_mas_de_2_horas_antes_queda_fuera_de_horario_y_no_cuenta_salvo_que_el_admin_lo_valide(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();
        Carbon::setTestNow('2026-12-20 17:44:00'); // prueba a las 11:44; el relevo tocaba mañana a las 07:00
        $this->relevoCompleto($this->juan, $this->pedro, $this->contratoPedro);

        $relevo = Relevo::sole();
        $this->assertTrue($relevo->fuera_de_horario);
        $this->assertFalse($relevo->cuenta_en_balance);
        $this->assertTrue(app(ControlDeTurnos::class)->balanceDelMes(CarbonImmutable::parse('2026-12-15'))->isEmpty());

        $this->actingAs($this->admin)->post(route('admin.relevos.balance', $relevo), ['cuenta' => 1])->assertRedirect();
        $this->assertTrue($relevo->fresh()->cuenta_en_balance);
        $this->assertCount(2, app(ControlDeTurnos::class)->balanceDelMes(CarbonImmutable::parse('2026-12-15')));

        $this->actingAs($this->admin)->get(route('admin.relevos', ['mes' => '2026-12']))->assertOk()->assertSee('Fuera de horario');
    }

    public function test_el_admin_ve_turnos_ahora_decide_y_ve_la_pagina_de_relevos(): void
    {
        $this->llegada($this->juan, $this->contratoJuan)->assertCreated();
        Carbon::setTestNow('2026-12-21 13:30:00');

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Turnos ahora')->assertSee('Relevo atrasado 30 min')->assertSee('Juan Pérez');
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->assertSee('Turnos ahora');

        $this->llegada($this->pedro, $this->contratoPedro);
        $this->entregar($this->juan);
        $this->actingAs($this->pedro)->postJson(route('mi-turno.rechazar'), ['motivo' => 'Falta una llave.']);
        $this->actingAs($this->admin)->get(route('admin.turnos.ahora'))->assertOk()
            ->assertSee('Predio Norte')->assertSee('Entrega rechazada')->assertSee('Falta una llave.')
            ->assertSee('Autorizar la entrega')->assertSee('Pedir otro reporte');

        $this->actingAs($this->admin)->post(route('admin.relevos.autorizar', Relevo::sole()), ['nota' => 'Revisado.']);
        $this->actingAs($this->admin)->get(route('admin.relevos', ['mes' => '2026-12']))
            ->assertOk()->assertSee('30 min tarde')->assertSee('a su favor')->assertSee('en contra')->assertSee('Autorizó');

        $this->actingAs($this->juan)->get(route('admin.relevos'))->assertRedirect();
    }

    public function test_mi_turno_muestra_el_paso_que_corresponde(): void
    {
        $this->actingAs($this->juan)->get(route('mi-turno'))->assertOk()->assertSee('Marcar entrada');

        $this->llegada($this->juan, $this->contratoJuan);
        $this->actingAs($this->juan)->get(route('mi-turno'))->assertOk()->assertSee('En la zona')->assertDontSee('Marcar entrada');
        $this->actingAs($this->pedro)->get(route('mi-turno'))->assertOk()->assertSee('Llegué para el relevo');

        $this->llegada($this->pedro, $this->contratoPedro);
        $this->actingAs($this->juan)->get(route('mi-turno'))->assertOk()->assertSee('Llena tu reporte de entrega')->assertSee('Entregar turno');
        $this->actingAs($this->pedro)->get(route('mi-turno'))->assertOk()->assertSee('Espera el reporte de entrega');

        $this->entregar($this->juan, novedades: true, texto: 'Foco fundido en la bodega.');
        $this->actingAs($this->pedro)->get(route('mi-turno'))->assertOk()
            ->assertSee('con novedades')->assertSee('Foco fundido en la bodega.')->assertSee('Acepto la entrega')->assertSee('No acepto la entrega');
        $this->actingAs($this->juan)->get(route('mi-turno'))->assertOk()->assertSee('Espera a que Pedro López lo acepte', false);
    }
}
