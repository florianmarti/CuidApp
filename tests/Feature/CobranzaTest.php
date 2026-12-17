<?php

namespace Tests\Feature;

use App\Models\Cargo;
use App\Models\User;
use App\Models\Zona;
use App\Services\Cobros\GeneradorCargos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaCobranza;
use Tests\TestCase;

class CobranzaTest extends TestCase
{
    use CreaCobranza, RefreshDatabase;

    public function test_el_comite_guarda_el_plan_en_centavos(): void
    {
        $comite = User::factory()->create();
        $zona = Zona::create(['name' => 'Privada', 'user_id' => $comite->id]);

        $this->actingAs($comite)
            ->put(route('cobranza.plan', $zona), ['cuota' => '350.50', 'dia_limite_pago' => 10, 'dias_gracia' => 5, 'activo' => 1])
            ->assertSessionHasNoErrors();

        $this->assertSame(35050, $zona->fresh()->plan->cuota_centavos);
    }

    public function test_otro_usuario_no_puede_ver_ni_cambiar_la_cobranza_ajena(): void
    {
        $zona = $this->crearZonaConPlan();
        $intruso = User::factory()->create();

        $this->actingAs($intruso)->get(route('cobranza.index', $zona))->assertForbidden();
        $this->actingAs($intruso)
            ->put(route('cobranza.plan', $zona), ['cuota' => '1', 'dia_limite_pago' => 1, 'dias_gracia' => 0])
            ->assertForbidden();
        $this->assertSame(35000, $zona->fresh()->plan->cuota_centavos);
    }

    public function test_un_admin_puede_ver_la_cobranza_de_cualquier_zona(): void
    {
        $zona = $this->crearZonaConPlan();
        $this->crearCasa($zona);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('cobranza.index', $zona))
            ->assertOk()
            ->assertSee('Calle Fresno 12');
    }

    public function test_el_dia_limite_no_puede_pasar_de_28(): void
    {
        $zona = $this->crearZonaConPlan();

        $this->actingAs($zona->user)
            ->put(route('cobranza.plan', $zona), ['cuota' => '350', 'dia_limite_pago' => 31, 'dias_gracia' => 5])
            ->assertSessionHasErrors('dia_limite_pago');
    }

    public function test_agregar_casa_y_no_duplicarla(): void
    {
        $zona = $this->crearZonaConPlan();
        $datos = ['calle' => 'Calle Fresno', 'numero' => '12'];

        $this->actingAs($zona->user)->post(route('cobranza.casas.store', $zona), $datos)->assertSessionHasNoErrors();
        $this->actingAs($zona->user)->post(route('cobranza.casas.store', $zona), $datos)->assertSessionHasErrors('numero');

        $this->assertSame(1, $zona->casas()->count());
    }

    public function test_vincular_vecino_por_correo_y_el_primero_es_titular(): void
    {
        $zona = $this->crearZonaConPlan();
        $casa = $this->crearCasa($zona);
        $vecino = User::factory()->create(['email' => 'ana@ejemplo.com']);

        $this->actingAs($zona->user)
            ->post(route('cobranza.casas.vecinos', [$zona, $casa]), ['email' => 'ana@ejemplo.com'])
            ->assertSessionHasNoErrors();

        $this->assertTrue((bool) $casa->vecinos()->first()->pivot->es_titular);
        $this->assertSame($vecino->id, $casa->titular()->id);
    }

    public function test_no_se_puede_tocar_una_casa_de_otra_zona(): void
    {
        $zona = $this->crearZonaConPlan();
        $otraZona = $this->crearZonaConPlan();
        $casaAjena = $this->crearCasa($otraZona);

        $this->actingAs($zona->user)
            ->post(route('cobranza.casas.vecinos', [$zona, $casaAjena]), ['email' => 'x@ejemplo.com'])
            ->assertNotFound();
    }

    public function test_generar_cargos_no_duplica_si_corre_dos_veces(): void
    {
        $zona = $this->crearZonaConPlan();
        $this->crearCasa($zona, null, '1');
        $this->crearCasa($zona, null, '2');
        $inactiva = $this->crearCasa($zona, null, '3');
        $inactiva->update(['activa' => false]);

        $generador = app(GeneradorCargos::class);
        $hoy = Carbon::create(2027, 2, 1);

        $this->assertSame(2, $generador->generar($hoy));
        $this->assertSame(0, $generador->generar($hoy));

        $cargo = Cargo::first();
        $this->assertSame('2027-02', $cargo->periodo);
        $this->assertSame('2027-02-10', $cargo->vence_el->toDateString());
        $this->assertSame(35000, $cargo->monto_centavos);
        $this->assertSame('Vigilancia febrero 2027', $cargo->concepto);
    }

    public function test_cambiar_la_cuota_no_cambia_los_cargos_ya_creados(): void
    {
        $zona = $this->crearZonaConPlan();
        $casa = $this->crearCasa($zona);
        $cargo = $this->crearCargo($casa);

        $zona->plan->update(['cuota_centavos' => 50000]);

        $this->assertSame(35000, $cargo->fresh()->monto_centavos);
    }

    public function test_pago_en_efectivo_completo_marca_el_cargo_pagado(): void
    {
        Storage::fake('local');
        $zona = $this->crearZonaConPlan();
        $cargo = $this->crearCargo($this->crearCasa($zona));

        $this->actingAs($zona->user)->post(route('cobranza.pagos.store', [$zona, $cargo]), [
            'monto' => '350',
            'metodo' => 'efectivo',
            'pagado_el' => now()->toDateString(),
            'comprobante' => UploadedFile::fake()->image('recibo.jpg'),
        ])->assertSessionHasNoErrors();

        $cargo->refresh();
        $this->assertSame(Cargo::PAGADO, $cargo->estado);
        $pago = $cargo->pagos()->first();
        $this->assertSame($zona->user_id, $pago->registrado_por);
        Storage::disk('local')->assertExists($pago->comprobante_path);
    }

    public function test_pago_parcial_deja_el_cargo_pendiente_y_no_acepta_mas_de_lo_que_falta(): void
    {
        $zona = $this->crearZonaConPlan();
        $cargo = $this->crearCargo($this->crearCasa($zona));
        $datos = ['metodo' => 'transferencia', 'pagado_el' => now()->toDateString()];

        $this->actingAs($zona->user)->post(route('cobranza.pagos.store', [$zona, $cargo]), $datos + ['monto' => '200']);
        $this->assertSame(Cargo::PENDIENTE, $cargo->fresh()->estado);
        $this->assertSame(15000, $cargo->fresh()->restanteCentavos());

        $this->actingAs($zona->user)
            ->post(route('cobranza.pagos.store', [$zona, $cargo]), $datos + ['monto' => '200'])
            ->assertSessionHasErrors('monto');

        $this->actingAs($zona->user)->post(route('cobranza.pagos.store', [$zona, $cargo]), $datos + ['monto' => '150']);
        $this->assertSame(Cargo::PAGADO, $cargo->fresh()->estado);
    }

    public function test_un_vecino_no_puede_registrarse_pagos_a_si_mismo(): void
    {
        $vecino = User::factory()->create();
        $zona = $this->crearZonaConPlan();
        $cargo = $this->crearCargo($this->crearCasa($zona, $vecino));

        $this->actingAs($vecino)->post(route('cobranza.pagos.store', [$zona, $cargo]), [
            'monto' => '350', 'metodo' => 'efectivo', 'pagado_el' => now()->toDateString(),
        ])->assertForbidden();

        $this->assertSame(Cargo::PENDIENTE, $cargo->fresh()->estado);
    }

    public function test_el_comprobante_es_privado(): void
    {
        Storage::fake('local');
        $vecino = User::factory()->create();
        $zona = $this->crearZonaConPlan();
        $cargo = $this->crearCargo($this->crearCasa($zona, $vecino));

        $this->actingAs($zona->user)->post(route('cobranza.pagos.store', [$zona, $cargo]), [
            'monto' => '350', 'metodo' => 'efectivo', 'pagado_el' => now()->toDateString(),
            'comprobante' => UploadedFile::fake()->create('recibo.pdf', 10, 'application/pdf'),
        ]);
        $pago = $cargo->pagos()->first();

        $this->actingAs($vecino)->get(route('pagos.comprobante', $pago))->assertOk();
        $this->actingAs($zona->user)->get(route('pagos.comprobante', $pago))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('pagos.comprobante', $pago))->assertForbidden();
        auth()->logout();
        $this->get(route('pagos.comprobante', $pago))->assertRedirect(route('login'));
    }

    public function test_cancelar_un_cargo_sin_pagos(): void
    {
        $zona = $this->crearZonaConPlan();
        $cargo = $this->crearCargo($this->crearCasa($zona));

        $this->actingAs($zona->user)->post(route('cobranza.cargos.cancelar', [$zona, $cargo]))->assertSessionHasNoErrors();

        $this->assertSame(Cargo::CANCELADO, $cargo->fresh()->estado);
    }

    public function test_estados_calculados_por_fecha(): void
    {
        $zona = $this->crearZonaConPlan();
        $cargo = $this->crearCargo($this->crearCasa($zona), '2027-01', 35000, '2027-01-10');

        $this->assertSame('Pendiente', $cargo->estadoVisible(Carbon::create(2027, 1, 10)));
        $this->assertSame('Vencido', $cargo->estadoVisible(Carbon::create(2027, 1, 11)));
        $this->assertSame('Vencido', $cargo->estadoVisible(Carbon::create(2027, 1, 15)));
        $this->assertSame('En mora', $cargo->estadoVisible(Carbon::create(2027, 1, 16)));
    }
}
