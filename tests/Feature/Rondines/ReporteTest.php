<?php

namespace Tests\Feature\Rondines;

use App\Models\ReporteCompartido;
use App\Models\User;
use App\Services\Rondines\GeneradorReporte;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReporteTest extends TestCase
{
    use ConEscenarioDeRondines;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutVite();
        // 18 dic 2026, 08:00 en CDMX (14:00 UTC).
        Carbon::setTestNow('2026-12-18 14:00:00');
    }

    /** Turno nocturno del 17 dic con un hueco de 02:30 a 06:30. */
    private function semanaConHueco(): array
    {
        $e = $this->escenario('Nocturno');
        foreach (['00:30', '01:30', '02:30', '06:30', '19:30', '20:30', '21:30', '22:30', '23:30'] as $h) {
            $this->rondinEn($e, "2026-12-17 {$h}");
        }
        // Un rondín a mediodía está fuera del horario nocturno: cuenta como
        // rondín registrado, pero no llena ni crea huecos.
        $this->rondinEn($e, '2026-12-17 12:00');

        return $e;
    }

    public function test_calcula_cumplimiento_y_huecos_solo_en_horario_de_guardia(): void
    {
        $e = $this->semanaConHueco();
        $r = app(GeneradorReporte::class)->generar($e['zona'], '2026-12-17', '2026-12-17');

        // Ventanas: 00:00–07:00 (7 pasadas) y 19:00–24:00 (5 pasadas).
        $this->assertSame(10, $r['totales']['rondines']);
        $this->assertSame(12, $r['totales']['esperados']);
        $this->assertSame(9, $r['totales']['cumplidos']);
        $this->assertSame(75, $r['totales']['porcentaje']);
        $this->assertSame(1, $r['totales']['huecos']);

        $hueco = $r['puntos'][0]['huecos'][0];
        $this->assertSame('02:30', $hueco['desde']->format('H:i'));
        $this->assertSame('06:30', $hueco['hasta']->format('H:i'));
        $this->assertSame(240, $hueco['minutos']);
    }

    public function test_un_turno_diurno_no_cuenta_la_noche(): void
    {
        $e = $this->escenario('Diurno');
        $r = app(GeneradorReporte::class)->generar($e['zona'], '2026-12-17', '2026-12-17');

        // 07:00 a 19:00 sin un solo rondín: 12 pasadas esperadas, un hueco de 12 h.
        $this->assertSame(12, $r['totales']['esperados']);
        $this->assertSame(0, $r['totales']['cumplidos']);
        $this->assertSame(720, $r['puntos'][0]['huecos'][0]['minutos']);
    }

    public function test_el_futuro_no_cuenta_como_hueco(): void
    {
        $e = $this->escenario('Diurno');
        // Hoy 18 dic a las 08:00: solo ha pasado 1 h del turno diurno.
        $r = app(GeneradorReporte::class)->generar($e['zona'], '2026-12-18', '2026-12-18');
        $this->assertSame(1, $r['totales']['esperados']);
    }

    public function test_el_admin_ve_el_reporte_y_crea_un_enlace(): void
    {
        $admin = User::factory()->admin()->create();
        $e = $this->semanaConHueco();

        $this->actingAs($admin)
            ->get(route('admin.reportes.index', ['zona_id' => $e['zona']->id, 'desde' => '2026-12-17', 'hasta' => '2026-12-17']))
            ->assertOk()
            ->assertSee('Reporte de vigilancia')
            ->assertSee('75%')
            ->assertSee('Portón norte');

        $this->actingAs($admin)->post(route('admin.reportes.compartir'), [
            'zona_id' => $e['zona']->id, 'desde' => '2026-12-17', 'hasta' => '2026-12-17',
        ])->assertRedirect();

        $enlace = ReporteCompartido::sole();
        $this->assertTrue($enlace->expira_en->equalTo(now()->addDays(30)));

        $this->actingAs($admin)
            ->get(route('admin.reportes.index', ['zona_id' => $e['zona']->id, 'desde' => '2026-12-17', 'hasta' => '2026-12-17']))
            ->assertSee('wa.me/?text=', false);
    }

    public function test_el_enlace_firmado_abre_sin_cuenta(): void
    {
        $e = $this->semanaConHueco();
        $e['zona']->forceFill(['es_demo' => true])->save();
        $enlace = $this->enlace($e);

        $this->get($enlace->url())
            ->assertOk()
            ->assertSee('Bodega Iztacalco')
            ->assertSee('Datos de demostración')
            ->assertSee('noindex', false)
            ->assertSee('llama al 911');
    }

    public function test_sin_firma_o_con_firma_ajena_responde_403(): void
    {
        $e = $this->semanaConHueco();
        $enlace = $this->enlace($e);
        $otro = $this->enlace($e);

        $this->get('/r/'.$enlace->uuid)->assertForbidden();

        // La firma de un enlace no sirve para otro.
        $firmaAjena = str_replace($otro->uuid, $enlace->uuid, $otro->url());
        $this->get($firmaAjena)->assertForbidden();
    }

    public function test_vencido_o_anulado_responde_410(): void
    {
        $e = $this->semanaConHueco();
        $enlace = $this->enlace($e);
        $url = $enlace->url();

        $enlace->forceFill(['revocado_en' => now()])->save();
        $this->get($url)->assertStatus(410)->assertSee('ya no está disponible');

        $otro = $this->enlace($e);
        $urlOtro = $otro->url();
        Carbon::setTestNow(now()->addDays(31));
        $this->get($urlOtro)->assertStatus(410);
    }

    public function test_las_fotos_salen_solo_con_firma_y_del_mismo_predio(): void
    {
        $e = $this->escenario();
        $rondin = $this->rondinEn($e, '2026-12-17 23:30', conArchivo: true);
        $enlace = $this->enlace($e);

        $url = $enlace->url('reportes.publico.foto', ['tipo' => 'rondin', 'id' => $rondin->id, 'version' => 'estampada']);
        $respuesta = $this->get($url)->assertOk();
        $this->assertSame('image/jpeg', $respuesta->headers->get('Content-Type'));

        // Pedir la "original" por el enlace público entrega la estampada.
        $original = $this->get($enlace->url('reportes.publico.foto', ['tipo' => 'rondin', 'id' => $rondin->id, 'version' => 'original']));
        $this->assertNotSame('ORIGINAL', $original->streamedContent());

        // Sin firma: 403.
        $this->get(route('reportes.publico.foto', [$enlace->uuid, 'rondin', $rondin->id]))->assertForbidden();

        // Foto de otro predio con una firma válida de este reporte: 404.
        $otro = $this->escenario();
        $ajeno = $this->rondinEn($otro, '2026-12-17 23:30', conArchivo: true);
        $this->get($enlace->url('reportes.publico.foto', ['tipo' => 'rondin', 'id' => $ajeno->id]))->assertNotFound();

        // Foto del mismo predio pero fuera del periodo: 404.
        $viejo = $this->rondinEn($e, '2026-12-01 23:30', conArchivo: true);
        $this->get($enlace->url('reportes.publico.foto', ['tipo' => 'rondin', 'id' => $viejo->id]))->assertNotFound();
    }

    public function test_el_admin_puede_ver_la_foto_original(): void
    {
        $admin = User::factory()->admin()->create();
        $e = $this->escenario();
        $rondin = $this->rondinEn($e, '2026-12-17 23:30', conArchivo: true);

        $respuesta = $this->actingAs($admin)->get(route('admin.evidencias', ['rondin', $rondin->id, 'version' => 'original']))->assertOk();
        $this->assertSame('ORIGINAL', $respuesta->streamedContent());

        // Un vecino no.
        $this->actingAs($e['dueno'])->get(route('admin.evidencias', ['rondin', $rondin->id]))->assertRedirect('/dashboard');
    }

    public function test_descarga_el_pdf(): void
    {
        $admin = User::factory()->admin()->create();
        $e = $this->semanaConHueco();

        $this->actingAs($admin)
            ->get(route('admin.reportes.pdf', ['zona_id' => $e['zona']->id, 'desde' => '2026-12-17', 'hasta' => '2026-12-17']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        auth()->logout();
        $this->get($this->enlace($e)->url('reportes.publico.pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    private function enlace(array $e): ReporteCompartido
    {
        $enlace = new ReporteCompartido;
        $enlace->forceFill([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'zona_id' => $e['zona']->id,
            'creado_por' => User::factory()->admin()->create()->id,
            'desde' => '2026-12-17',
            'hasta' => '2026-12-17',
            'expira_en' => now()->addDays(30),
        ])->save();

        return $enlace;
    }
}
