<?php

namespace Tests\Feature;

use App\Models\Cargo;
use App\Models\Notification;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCobranza;
use Tests\TestCase;

/**
 * Los avisos se arman a mano con la misma forma que manda Stripe y se firman
 * con un secreto de prueba. Nada sale a internet.
 */
class StripeWebhookTest extends TestCase
{
    use CreaCobranza, RefreshDatabase;

    private const SECRETO = 'whsec_prueba_local';

    protected function setUp(): void
    {
        parent::setUp();
        config(['cashier.webhook.secret' => self::SECRETO]);
    }

    private function evento(string $id, string $tipo, Cargo $cargo, array $sesion = []): array
    {
        return [
            'id' => $id,
            'type' => $tipo,
            'data' => ['object' => array_merge([
                'id' => 'cs_test_'.$cargo->id,
                'object' => 'checkout.session',
                'amount_total' => $cargo->monto_centavos,
                'currency' => 'mxn',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_'.$cargo->id,
                'metadata' => ['cargo_id' => (string) $cargo->id, 'casa_id' => (string) $cargo->casa_id],
            ], $sesion)],
        ];
    }

    private function enviar(array $evento, ?string $secreto = self::SECRETO)
    {
        $cuerpo = json_encode($evento);
        $headers = ['CONTENT_TYPE' => 'application/json'];

        if ($secreto !== null) {
            $t = time();
            $headers['HTTP_STRIPE_SIGNATURE'] = "t={$t},v1=".hash_hmac('sha256', "{$t}.{$cuerpo}", $secreto);
        }

        return $this->call('POST', '/stripe/webhook', [], [], [], $headers, $cuerpo);
    }

    private function cargo(): Cargo
    {
        return $this->crearCargo($this->crearCasa($this->crearZonaConPlan(), User::factory()->create()));
    }

    public function test_un_aviso_sin_firma_se_rechaza(): void
    {
        $cargo = $this->cargo();

        $this->enviar($this->evento('evt_1', 'checkout.session.completed', $cargo), null)->assertForbidden();
        $this->assertSame(Cargo::PENDIENTE, $cargo->fresh()->estado);
    }

    public function test_un_aviso_firmado_con_otro_secreto_se_rechaza(): void
    {
        $cargo = $this->cargo();

        $this->enviar($this->evento('evt_1', 'checkout.session.completed', $cargo), 'whsec_falso')->assertForbidden();
        $this->assertSame(0, Pago::count());
    }

    public function test_sin_secreto_configurado_no_se_acepta_ningun_aviso(): void
    {
        config(['cashier.webhook.secret' => null]);
        $cargo = $this->cargo();

        $this->enviar($this->evento('evt_1', 'checkout.session.completed', $cargo), 'cualquiera')->assertForbidden();
        $this->assertSame(0, Pago::count());
    }

    public function test_pago_con_tarjeta_confirmado_marca_el_cargo_pagado(): void
    {
        $cargo = $this->cargo();

        $this->enviar($this->evento('evt_1', 'checkout.session.completed', $cargo))->assertOk();

        $cargo->refresh();
        $this->assertSame(Cargo::PAGADO, $cargo->estado);
        $pago = $cargo->pagos()->first();
        $this->assertSame('stripe', $pago->metodo);
        $this->assertSame(35000, $pago->monto_centavos);
        $this->assertSame('cs_test_'.$cargo->id, $pago->stripe_checkout_session_id);
    }

    public function test_el_mismo_evento_dos_veces_registra_un_solo_pago(): void
    {
        $cargo = $this->cargo();
        $evento = $this->evento('evt_1', 'checkout.session.completed', $cargo);

        $this->enviar($evento)->assertOk();
        $this->enviar($evento)->assertOk();

        $this->assertSame(1, Pago::count());
    }

    public function test_dos_eventos_de_la_misma_sesion_registran_un_solo_pago(): void
    {
        $cargo = $this->cargo();

        $this->enviar($this->evento('evt_1', 'checkout.session.completed', $cargo))->assertOk();
        $this->enviar($this->evento('evt_2', 'checkout.session.async_payment_succeeded', $cargo))->assertOk();

        $this->assertSame(1, Pago::count());
    }

    public function test_spei_pendiente_no_marca_pago_hasta_que_llega_el_dinero(): void
    {
        $cargo = $this->cargo();

        // El vecino eligió SPEI: Stripe le muestra la CLABE, pero aún no paga.
        $this->enviar($this->evento('evt_1', 'checkout.session.completed', $cargo, ['payment_status' => 'unpaid']))->assertOk();
        $this->assertSame(Cargo::PENDIENTE, $cargo->fresh()->estado);
        $this->assertSame(0, Pago::count());

        // Llega la transferencia.
        $this->enviar($this->evento('evt_2', 'checkout.session.async_payment_succeeded', $cargo))->assertOk();
        $this->assertSame(Cargo::PAGADO, $cargo->fresh()->estado);
    }

    public function test_spei_fallido_avisa_al_vecino_y_no_registra_pago(): void
    {
        $cargo = $this->cargo();

        $this->enviar($this->evento('evt_1', 'checkout.session.async_payment_failed', $cargo, ['payment_status' => 'unpaid']))->assertOk();

        $this->assertSame(0, Pago::count());
        $this->assertTrue(Notification::where('user_id', $cargo->casa->vecinos->first()->id)->exists());
    }

    public function test_un_monto_menor_queda_como_abono_y_el_cargo_sigue_pendiente(): void
    {
        $cargo = $this->cargo();

        $this->enviar($this->evento('evt_1', 'checkout.session.completed', $cargo, ['amount_total' => 20000]))->assertOk();

        $this->assertSame(Cargo::PENDIENTE, $cargo->fresh()->estado);
        $this->assertSame(15000, $cargo->fresh()->restanteCentavos());
    }

    public function test_metadata_con_casa_que_no_coincide_se_ignora(): void
    {
        $cargo = $this->cargo();

        $this->enviar($this->evento('evt_1', 'checkout.session.completed', $cargo, [
            'metadata' => ['cargo_id' => (string) $cargo->id, 'casa_id' => '999'],
        ]))->assertOk();

        $this->assertSame(0, Pago::count());
    }

    public function test_otra_moneda_se_ignora(): void
    {
        $cargo = $this->cargo();

        $this->enviar($this->evento('evt_1', 'checkout.session.completed', $cargo, ['currency' => 'usd']))->assertOk();

        $this->assertSame(0, Pago::count());
    }

    public function test_eventos_que_no_usamos_responden_ok(): void
    {
        $cargo = $this->cargo();

        $this->enviar($this->evento('evt_1', 'customer.updated', $cargo))->assertOk();
        $this->assertSame(0, Pago::count());
    }
}
