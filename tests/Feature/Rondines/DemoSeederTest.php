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

        // Dos guardias 24x24 que se relevan; el turno de hoy queda abierto.
        $this->assertSame(2, $zona->contratos()->where('type', '24x24')->where('status', 'active')->count());
        $this->assertGreaterThan(5, \App\Models\Relevo::count());
        $this->assertSame(1, \App\Models\Turno::whereNull('fin_en')->count());
        $this->assertSame(1, \App\Models\Rondin::distinct()->count('vigilador_id') - 1, 'Los dos guardias tienen rondines.');

        // Correrlo dos veces no duplica.
        $this->seed(DemoRondinesSeeder::class);
        $this->assertSame(1, Zona::where('es_demo', true)->count());
    }

    public function test_la_demo_vieja_recibe_al_guardia_de_relevo(): void
    {
        Storage::fake('local');
        $dueno = \App\Models\User::factory()->create();
        $juan = \App\Models\User::factory()->vigiladorConExpediente()->create(['name' => 'Juan Pérez']);
        $zona = Zona::create(['name' => 'Predio de demostración', 'user_id' => $dueno->id]);
        $zona->forceFill(['es_demo' => true])->save();
        $contrato = \App\Models\Contrato::create([
            'zona_id' => $zona->id, 'vigilador_id' => $juan->id, 'type' => 'Nocturno', 'status' => 'active',
            'start_date' => now()->subDays(9), 'end_date' => now()->addDays(50),
        ]);
        $punto = $zona->puntosControl()->create(['nombre' => 'Portón', 'latitud' => 19.4236, 'longitud' => -99.1627, 'radio_metros' => 25, 'frecuencia_minutos' => 60, 'activo' => true]);
        Storage::disk('local')->put('rondines/viejo.jpg', 'x');
        (new Rondin)->forceFill([
            'zona_id' => $zona->id, 'punto_control_id' => $punto->id, 'contrato_id' => $contrato->id, 'vigilador_id' => $juan->id,
            'latitud' => 19.4236, 'longitud' => -99.1627, 'precision_m' => 10, 'distancia_m' => 2,
            'foto_original_path' => 'rondines/viejo.jpg', 'foto_path' => 'rondines/viejo.jpg', 'foto_sha256' => str_repeat('a', 64),
            'registrado_en' => now()->subDays(2),
        ])->save();

        $this->seed(\Database\Seeders\DemoRelevoSeeder::class);

        $this->assertSame('24x24', $contrato->fresh()->type);
        $this->assertSame(2, $zona->contratos()->where('type', '24x24')->where('status', 'active')->count());
        $this->assertTrue(\App\Models\User::where('name', 'Pedro López')->exists());
        $this->assertFalse(Rondin::where('foto_sha256', str_repeat('a', 64))->exists(), 'El historial viejo se rehace.');
        Storage::disk('local')->assertMissing('rondines/viejo.jpg');
        $this->assertGreaterThan(5, \App\Models\Relevo::count());
        $this->assertSame(1, \App\Models\Turno::whereNull('fin_en')->count());

        // Correrlo otra vez no hace nada.
        $this->seed(\Database\Seeders\DemoRelevoSeeder::class);
        $this->assertSame(1, \App\Models\User::where('name', 'Pedro López')->count());
    }
}
