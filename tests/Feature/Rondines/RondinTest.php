<?php

namespace Tests\Feature\Rondines;

use App\Models\Rondin;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RondinTest extends TestCase
{
    use ConEscenarioDeRondines;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutVite();
    }

    private function registrar(array $e, float $metros = 5, float $precision = 12, ?User $quien = null)
    {
        return $this->actingAs($quien ?? $e['guardia'])
            ->postJson(route('mi-turno.rondines.store', $e['punto']), $this->aMetrosDe($e['punto'], $metros) + [
                'precision' => $precision,
                'foto' => $this->fotoNueva(),
            ]);
    }

    public function test_el_guardia_registra_un_rondin_dentro_del_radio(): void
    {
        $e = $this->escenario();
        Carbon::setTestNow('2026-12-18 05:30:00'); // 23:30 en CDMX

        $this->registrar($e)->assertCreated()->assertJsonPath('hora', '23:30');

        $rondin = Rondin::sole();
        $this->assertSame($e['contrato']->id, $rondin->contrato_id);
        $this->assertSame(12, $rondin->precision_m);
        $this->assertLessThanOrEqual(6, $rondin->distancia_m);
        $this->assertTrue($rondin->registrado_en->equalTo(now()), 'La hora que vale es la del servidor.');
        Storage::disk('local')->assertExists([$rondin->foto_path, $rondin->foto_original_path]);
        $this->assertNotSame($rondin->foto_path, $rondin->foto_original_path);
    }

    public function test_la_foto_queda_estampada_y_es_distinta_de_la_original(): void
    {
        $e = $this->escenario();
        $this->registrar($e)->assertCreated();
        $rondin = Rondin::sole();

        $original = Storage::disk('local')->get($rondin->foto_original_path);
        $estampada = Storage::disk('local')->get($rondin->foto_path);
        $this->assertNotSame(md5($original), md5($estampada));
        $this->assertNotFalse(imagecreatefromstring($estampada));
    }

    public function test_fuera_del_radio_se_rechaza(): void
    {
        $e = $this->escenario();
        // radio 25 + margen 10 = 35 m; a 60 m debe rechazar.
        $this->registrar($e, metros: 60)->assertUnprocessable()->assertJsonValidationErrors('distancia');
        $this->assertSame(0, Rondin::count());
    }

    public function test_dentro_del_margen_se_acepta(): void
    {
        $e = $this->escenario();
        $this->registrar($e, metros: 32)->assertCreated();
    }

    public function test_gps_impreciso_se_rechaza(): void
    {
        $e = $this->escenario();
        $this->registrar($e, precision: 80)->assertUnprocessable()->assertJsonValidationErrors('precision');
    }

    public function test_sin_foto_se_rechaza(): void
    {
        $e = $this->escenario();
        $this->actingAs($e['guardia'])
            ->postJson(route('mi-turno.rondines.store', $e['punto']), $this->aMetrosDe($e['punto'], 3) + ['precision' => 10])
            ->assertUnprocessable()->assertJsonValidationErrors('foto');
    }

    public function test_la_misma_foto_no_se_puede_usar_dos_veces(): void
    {
        $e = $this->escenario();
        $foto = $this->fotoNueva();
        $copia = tempnam(sys_get_temp_dir(), 'copia').'.jpg';
        copy($foto->getRealPath(), $copia);

        $datos = $this->aMetrosDe($e['punto'], 3) + ['precision' => 10];
        $this->actingAs($e['guardia'])->postJson(route('mi-turno.rondines.store', $e['punto']), $datos + ['foto' => $foto])->assertCreated();

        Carbon::setTestNow(now()->addMinutes(10));
        $this->actingAs($e['guardia'])->postJson(route('mi-turno.rondines.store', $e['punto']), $datos + [
            'foto' => new \Illuminate\Http\UploadedFile($copia, 'foto.jpg', 'image/jpeg', null, true),
        ])->assertUnprocessable()->assertJsonValidationErrors('foto');
    }

    public function test_no_se_repite_el_mismo_punto_en_menos_de_cinco_minutos(): void
    {
        $e = $this->escenario();
        $this->registrar($e)->assertCreated();
        $this->registrar($e)->assertUnprocessable()->assertJsonValidationErrors('punto');

        Carbon::setTestNow(now()->addMinutes(6));
        $this->registrar($e)->assertCreated();
    }

    public function test_sin_contrato_vigente_no_puede(): void
    {
        $e = $this->escenario();
        $e['contrato']->update(['status' => 'finished']);
        $this->registrar($e)->assertForbidden();
    }

    public function test_no_puede_registrar_en_un_predio_que_no_es_suyo(): void
    {
        $e = $this->escenario();
        $otraZona = Zona::create(['name' => 'Otro predio', 'user_id' => $e['dueno']->id]);
        $otroPunto = $otraZona->puntosControl()->create(['nombre' => 'Ajeno', 'latitud' => 19.39, 'longitud' => -99.09, 'radio_metros' => 25, 'frecuencia_minutos' => 60]);

        $this->actingAs($e['guardia'])->postJson(route('mi-turno.rondines.store', $otroPunto), [
            'latitud' => 19.39, 'longitud' => -99.09, 'precision' => 10, 'foto' => $this->fotoNueva(),
        ])->assertForbidden();
    }

    public function test_con_expediente_incompleto_no_puede(): void
    {
        $e = $this->escenario();
        $e['guardia']->documents()->where('type', 'Antecedentes penales')->delete();
        $this->registrar($e)->assertForbidden();
    }

    public function test_un_guardia_suspendido_no_puede(): void
    {
        $e = $this->escenario();
        $e['guardia']->forceFill(['is_suspended' => true])->save();
        // El middleware de cuenta (Fase 0) lo saca de la sesión antes de llegar.
        $this->registrar($e)->assertRedirect('/login');
        $this->assertSame(0, Rondin::count());
        // Y la regla del modelo también lo bloquea por si cambia el middleware.
        $this->assertFalse($e['guardia']->fresh()->puedeHacerRondines());
    }

    public function test_un_punto_desactivado_no_acepta_rondines(): void
    {
        $e = $this->escenario();
        $e['punto']->update(['activo' => false]);
        $this->registrar($e)->assertForbidden();
    }

    public function test_el_freno_corta_los_envios_en_rafaga(): void
    {
        $e = $this->escenario();
        $url = route('mi-turno.rondines.store', $e['punto']);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($e['guardia'])->postJson($url, [])->assertUnprocessable();
        }
        $this->actingAs($e['guardia'])->postJson($url, [])->assertTooManyRequests();
    }

    public function test_mi_turno_muestra_los_puntos_y_el_aviso_911(): void
    {
        $e = $this->escenario();
        $this->actingAs($e['guardia'])->get('/mi-turno')
            ->assertOk()
            ->assertSee('Portón norte')
            ->assertSee('Llama al 911')
            ->assertSee('capture="environment"', false);
    }

    public function test_mi_turno_separa_la_foto_del_incidente_de_la_del_rondin(): void
    {
        $e = $this->escenario();
        $this->actingAs($e['guardia'])->get('/mi-turno')
            ->assertOk()
            ->assertSee('toma la foto del punto y listo')
            ->assertSee('Para el rondín no hace falta llenar nada aquí')
            ->assertSee('Es otra foto, distinta a la del rondín')
            ->assertDontSee('Foto (obligatoria)');
    }

    public function test_el_rondin_avisa_que_no_falta_nada_mas(): void
    {
        $e = $this->escenario();
        $respuesta = $this->registrar($e)->assertCreated();
        $this->assertStringStartsWith('Rondín registrado en Portón norte', $respuesta->json('mensaje'));
        $this->assertStringEndsWith('Listo, no tienes que llenar nada más.', $respuesta->json('mensaje'));
    }

    public function test_mi_turno_explica_que_falta_del_expediente(): void
    {
        $guardia = User::factory()->vigilador()->create(['phone_verified' => false]);
        $this->actingAs($guardia)->get('/mi-turno')
            ->assertOk()
            ->assertSee('Todavía no puedes registrar rondines')
            ->assertSee('Antecedentes penales aprobados')
            ->assertSee('Contacto de emergencia');
    }

    public function test_un_vecino_no_entra_a_mi_turno(): void
    {
        $this->actingAs(User::factory()->create())->get('/mi-turno')->assertForbidden();
    }
}
