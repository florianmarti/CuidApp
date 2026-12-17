<?php

namespace Tests\Feature;

use App\Contracts\PasarelaPagos;
use App\Models\Cargo;
use App\Models\User;
use App\Services\Cobros\StripePasarela;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCobranza;
use Tests\Fakes\PasarelaFalsa;
use Tests\TestCase;

class EstadoCuentaTest extends TestCase
{
    use CreaCobranza, RefreshDatabase;

    private PasarelaFalsa $pasarela;

    protected function setUp(): void
    {
        parent::setUp();

        // Ningún test de este archivo llama a Stripe: usamos la pasarela falsa.
        $this->pasarela = new PasarelaFalsa;
        $this->instance(PasarelaPagos::class, $this->pasarela);
    }

    public function test_el_vecino_ve_sus_adeudos_y_no_los_de_otras_casas(): void
    {
        $vecino = User::factory()->create();
        $zona = $this->crearZonaConPlan();
        $this->crearCargo($this->crearCasa($zona, $vecino, '12'));
        $this->crearCargo($this->crearCasa($zona, User::factory()->create(), '99'));

        $this->actingAs($vecino)->get(route('cuenta.index'))
            ->assertOk()
            ->assertSee('Calle Fresno 12')
            ->assertDontSee('Calle Fresno 99')
            ->assertSee('$350.00')
            ->assertSee('no es un servicio de emergencias');
    }

    public function test_pagar_manda_a_la_pasarela_con_el_cargo_correcto(): void
    {
        $vecino = User::factory()->create();
        $cargo = $this->crearCargo($this->crearCasa($this->crearZonaConPlan(), $vecino));

        $this->actingAs($vecino)->post(route('cuenta.pagar', $cargo))
            ->assertRedirect('https://pagos.prueba.test/sesion/'.$cargo->id);

        $this->assertSame([$cargo->id], $this->pasarela->cargosCobrados);
    }

    public function test_no_se_puede_pagar_el_adeudo_de_otra_casa(): void
    {
        $cargoAjeno = $this->crearCargo($this->crearCasa($this->crearZonaConPlan(), User::factory()->create()));

        $this->actingAs(User::factory()->create())->post(route('cuenta.pagar', $cargoAjeno))->assertForbidden();
        $this->assertSame([], $this->pasarela->cargosCobrados);
    }

    public function test_no_se_puede_pagar_un_adeudo_ya_pagado(): void
    {
        $vecino = User::factory()->create();
        $cargo = $this->crearCargo($this->crearCasa($this->crearZonaConPlan(), $vecino));
        $cargo->forceFill(['estado' => Cargo::PAGADO])->save();

        $this->actingAs($vecino)->post(route('cuenta.pagar', $cargo))->assertForbidden();
    }

    public function test_volver_de_stripe_no_marca_el_pago(): void
    {
        $vecino = User::factory()->create();
        $cargo = $this->crearCargo($this->crearCasa($this->crearZonaConPlan(), $vecino));

        $this->actingAs($vecino)->get(route('cuenta.pago-enviado', $cargo))
            ->assertRedirect(route('cuenta.index'))
            ->assertSessionHas('success');

        $this->assertSame(Cargo::PENDIENTE, $cargo->fresh()->estado);
        $this->assertSame(0, $cargo->pagos()->count());
    }

    public function test_sin_claves_de_stripe_se_avisa_sin_romper(): void
    {
        config(['cashier.secret' => null]);
        $this->instance(PasarelaPagos::class, app(StripePasarela::class));
        $vecino = User::factory()->create();
        $cargo = $this->crearCargo($this->crearCasa($this->crearZonaConPlan(), $vecino));

        $this->actingAs($vecino)->from(route('cuenta.index'))->post(route('cuenta.pagar', $cargo))
            ->assertRedirect(route('cuenta.index'))
            ->assertSessionHas('error');
    }

    public function test_la_sesion_de_stripe_ofrece_tarjeta_y_spei_con_el_cargo_en_metadata(): void
    {
        $cargo = $this->crearCargo($this->crearCasa($this->crearZonaConPlan()));

        $opciones = app(StripePasarela::class)->opcionesDeSesion($cargo);

        $this->assertSame(['card', 'customer_balance'], $opciones['payment_method_types']);
        $this->assertSame('mx_bank_transfer', $opciones['payment_method_options']['customer_balance']['bank_transfer']['type']);
        $this->assertSame((string) $cargo->id, $opciones['metadata']['cargo_id']);
        $this->assertSame((string) $cargo->casa_id, $opciones['payment_intent_data']['metadata']['casa_id']);
        $this->assertSame(route('cuenta.pago-enviado', $cargo), $opciones['success_url']);
        $this->assertSame('mxn', config('cashier.currency'));
    }
}
