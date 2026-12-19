<?php

namespace Tests\Feature\Rondines;

use App\Models\Incidente;
use App\Models\Rondin;
use App\Models\Zona;
use App\Services\Rondines\GeneradorReporte;
use Database\Seeders\DemoRondinesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_demo_crea_un_predio_marcado_con_una_semana_de_rondines(): void
    {
        Storage::fake('local');
        $this->seed(DemoRondinesSeeder::class);

        $zona = Zona::where('es_demo', true)->sole();
        $this->assertSame(4, $zona->puntosControl()->count());
        $this->assertGreaterThan(200, Rondin::count());
        $this->assertSame(2, Incidente::count());

        $reporte = app(GeneradorReporte::class)->generar($zona, now('America/Mexico_City')->subDays(7)->format('Y-m-d'), now('America/Mexico_City')->format('Y-m-d'));
        $this->assertGreaterThan(0, $reporte['totales']['huecos']);
        $this->assertGreaterThan(70, $reporte['totales']['porcentaje']);

        // Correrlo dos veces no duplica.
        $this->seed(DemoRondinesSeeder::class);
        $this->assertSame(1, Zona::where('es_demo', true)->count());
    }
}
