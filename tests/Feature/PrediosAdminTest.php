<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PrediosAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin', 'is_confirmed' => true])->save();

        return $admin;
    }

    public function test_el_admin_crea_un_predio_y_llega_al_mapa(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.puntos.zonas'))
            ->assertOk()->assertSee('Cómo se agrega un punto a cuidar')->assertSee('Nuevo predio');

        $respuesta = $this->actingAs($admin)->post(route('admin.predios.store'), ['name' => 'Bodega Insurgentes']);

        $zona = Zona::where('name', 'Bodega Insurgentes')->firstOrFail();
        $respuesta->assertRedirect(route('admin.puntos.index', $zona));
        $this->assertSame($admin->id, $zona->user_id);
    }

    public function test_solo_acepta_como_dueno_una_cuenta_de_vecino(): void
    {
        $admin = $this->admin();
        $guardia = User::factory()->create();
        $guardia->forceFill(['role' => 'vigilador'])->save();

        $this->actingAs($admin)->post(route('admin.predios.store'), ['name' => 'X', 'user_id' => $guardia->id])
            ->assertSessionHasErrors('user_id');
    }

    public function test_un_no_admin_no_crea_predios(): void
    {
        $vecino = User::factory()->create();
        $vecino->forceFill(['role' => 'user', 'is_confirmed' => true])->save();

        $this->actingAs($vecino)->post(route('admin.predios.store'), ['name' => 'X'])->assertRedirect('/dashboard');
        $this->assertDatabaseMissing('zonas', ['name' => 'X']);
    }

    public function test_la_migracion_renombra_dni_sin_tocar_la_verificacion(): void
    {
        $usuario = User::factory()->create();
        DB::table('documents')->insert(['user_id' => $usuario->id, 'file_path' => 'ine.jpg', 'type' => 'DNI', 'verified' => true, 'created_at' => now(), 'updated_at' => now()]);

        (require database_path('migrations/2026_12_20_000005_renombrar_dni_a_identificacion_oficial.php'))->up();

        $this->assertDatabaseHas('documents', ['user_id' => $usuario->id, 'type' => Document::IDENTIFICACION, 'verified' => true]);
        $this->assertDatabaseMissing('documents', ['type' => 'DNI']);
    }
}
