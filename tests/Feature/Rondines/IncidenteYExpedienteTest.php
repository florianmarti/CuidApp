<?php

namespace Tests\Feature\Rondines;

use App\Models\Document;
use App\Models\Incidente;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IncidenteYExpedienteTest extends TestCase
{
    use ConEscenarioDeRondines;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutVite();
    }

    public function test_el_guardia_reporta_un_incidente_y_avisa_al_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $e = $this->escenario();

        $this->actingAs($e['guardia'])->postJson(route('mi-turno.incidentes.store'), [
            'zona_id' => $e['zona']->id,
            'tipo' => 'persona_sospechosa',
            'nota' => 'Auto sin placas dando vueltas.',
            'foto' => $this->fotoNueva(),
        ])->assertCreated()->assertJsonFragment(['mensaje' => 'Incidente enviado. El administrador ya recibió el aviso. Si hay peligro, llama al 911.']);

        $incidente = Incidente::sole();
        $this->assertNull($incidente->latitud, 'Sin GPS también se acepta: lo urgente es el aviso.');
        Storage::disk('local')->assertExists($incidente->foto_path);

        $aviso = Notification::where('user_id', $admin->id)->sole();
        $this->assertStringContainsString('Persona sospechosa', $aviso->message);
        $this->assertStringContainsString('Bodega Iztacalco', $aviso->message);
    }

    public function test_incidente_requiere_foto_y_tipo_valido(): void
    {
        $e = $this->escenario();
        $this->actingAs($e['guardia'])->postJson(route('mi-turno.incidentes.store'), [
            'zona_id' => $e['zona']->id, 'tipo' => 'ovni',
        ])->assertUnprocessable()->assertJsonValidationErrors(['foto', 'tipo']);
    }

    public function test_incidente_en_un_predio_ajeno_se_rechaza(): void
    {
        $e = $this->escenario();
        $otro = $this->escenario();
        $this->actingAs($e['guardia'])->postJson(route('mi-turno.incidentes.store'), [
            'zona_id' => $otro['zona']->id, 'tipo' => 'dano', 'foto' => $this->fotoNueva(),
        ])->assertForbidden();
    }

    public function test_el_expediente_pide_los_tres_documentos_telefono_y_contacto(): void
    {
        $guardia = User::factory()->create(['role' => 'vigilador', 'phone_verified' => false]);
        $this->assertSame([
            'Identificación oficial aprobada (INE, licencia o pasaporte)', 'Antecedentes penales aprobados', 'Foto (selfie) aprobada',
            'Teléfono verificado por el admin', 'Contacto de emergencia (en tu perfil)',
        ], $guardia->faltantesDelExpediente());

        $completo = User::factory()->vigiladorConExpediente()->create();
        $this->assertSame([], $completo->faltantesDelExpediente());
        $this->assertTrue($completo->puedeHacerRondines());
    }

    public function test_el_guardia_guarda_sobrenombre_y_contacto_de_emergencia(): void
    {
        $guardia = User::factory()->vigilador()->create();
        $this->actingAs($guardia)->patch('/profile', [
            'name' => $guardia->name,
            'email' => $guardia->email,
            'sobrenombre' => 'Chava',
            'contacto_emergencia_nombre' => 'Lupita',
            'contacto_emergencia_telefono' => '55 1234 5678',
        ])->assertSessionHasNoErrors();

        $guardia->refresh();
        $this->assertSame('Chava', $guardia->sobrenombre);
        $this->assertSame('Chava', $guardia->nombreParaFoto());
        $this->assertSame('Lupita', $guardia->contacto_emergencia_nombre);
    }

    public function test_sin_sobrenombre_la_foto_lleva_nombre_e_inicial(): void
    {
        $this->assertSame('Salvador R.', User::factory()->make(['name' => 'Salvador Ramírez'])->nombreParaFoto());
    }

    public function test_el_admin_rechaza_un_documento_con_motivo(): void
    {
        $admin = User::factory()->admin()->create();
        $guardia = User::factory()->vigilador()->create();
        $doc = Document::create(['user_id' => $guardia->id, 'file_path' => 'x.jpg', 'type' => 'Antecedentes penales', 'verified' => null]);

        $this->actingAs($admin)
            ->delete(route('admin.delete-document', $doc), ['motivo' => 'la constancia tiene más de 3 meses'])
            ->assertRedirect();

        $this->assertModelMissing($doc);
        $aviso = Notification::where('user_id', $guardia->id)->sole();
        $this->assertSame(
            'Tu documento (Antecedentes penales) fue rechazado. Motivo: la constancia tiene más de 3 meses. Sube uno nuevo desde tu perfil.',
            $aviso->message
        );
    }

    public function test_la_pantalla_de_vigiladores_muestra_el_expediente(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->vigiladorConExpediente()->create(['name' => 'Completo López']);
        User::factory()->vigilador()->create(['name' => 'Incompleto Díaz']);

        $this->actingAs($admin)->get('/admin/vigiladores')
            ->assertOk()
            ->assertSee('Completo')
            ->assertSee('Antecedentes penales aprobados');
    }
}
