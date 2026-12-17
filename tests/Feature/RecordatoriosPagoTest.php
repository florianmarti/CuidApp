<?php

namespace Tests\Feature;

use App\Mail\RecordatorioPagoMail;
use App\Models\Cargo;
use App\Models\RecordatorioPago;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCobranza;
use Tests\TestCase;

class RecordatoriosPagoTest extends TestCase
{
    use CreaCobranza, RefreshDatabase;

    private Cargo $cargo;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        // Vence el 10 de enero, con 5 días de gracia.
        $this->cargo = $this->crearCargo($this->crearCasa($this->crearZonaConPlan(), User::factory()->create()));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function correrEl(string $fecha): void
    {
        Carbon::setTestNow(Carbon::parse($fecha.' 09:00'));
        $this->artisan('cobros:recordatorios')->assertSuccessful();
    }

    public function test_nada_antes_de_tres_dias(): void
    {
        $this->correrEl('2027-01-06');
        Mail::assertNothingSent();
    }

    public function test_previo_tres_dias_antes_y_una_sola_vez(): void
    {
        $this->correrEl('2027-01-07');
        $this->correrEl('2027-01-08');

        Mail::assertSent(RecordatorioPagoMail::class, 1);
        Mail::assertSent(RecordatorioPagoMail::class, fn ($m) => $m->tipo === RecordatorioPago::PREVIO);
    }

    public function test_vencimiento_y_mora(): void
    {
        $this->correrEl('2027-01-10');
        $this->correrEl('2027-01-15');
        $this->correrEl('2027-01-16');
        $this->correrEl('2027-01-20');

        $this->assertEqualsCanonicalizing(
            [RecordatorioPago::VENCIMIENTO, RecordatorioPago::MORA],
            RecordatorioPago::pluck('tipo')->all()
        );
        Mail::assertSent(RecordatorioPagoMail::class, 2);
    }

    public function test_un_cargo_pagado_no_recibe_recordatorios(): void
    {
        $this->cargo->forceFill(['estado' => Cargo::PAGADO])->save();

        $this->correrEl('2027-01-10');
        Mail::assertNothingSent();
    }

    public function test_el_correo_habla_de_tu_y_recuerda_el_911(): void
    {
        $correo = new RecordatorioPagoMail($this->cargo->fresh(['casa.zona']), RecordatorioPago::PREVIO);

        $correo->assertSeeInText('Tu cuota de Vigilancia enero 2027 ($350.00) vence el 10/01/2027.');
        $correo->assertSeeInText('llama al 911');
    }
}
