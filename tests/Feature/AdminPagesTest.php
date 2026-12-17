<?php

namespace Tests\Feature;

use App\Models\Contrato;
use App\Models\Document;
use App\Models\Notification;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Prueba de humo: las pantallas que cambiaron en la Fase 0 cargan sin errores.
 */
class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_render(): void
    {
        $admin = User::factory()->admin()->create();
        $vigilador = User::factory()->vigilador()->create(['phone_verified' => false]);
        $selfie = Document::create(['user_id' => $vigilador->id, 'file_path' => 's.jpg', 'type' => 'Selfie', 'verified' => null]);
        Notification::create(['user_id' => $admin->id, 'message' => 'Nuevo documento', 'read' => false, 'data' => ['document_id' => $selfie->id]]);
        Notification::create(['user_id' => $admin->id, 'message' => 'Aviso viejo. Documento ID: '.$selfie->id, 'read' => false]);
        $zona = Zona::create(['name' => 'Zona Norte', 'user_id' => User::factory()->create()->id]);
        $contrato = Contrato::create(['zona_id' => $zona->id, 'type' => 'Nocturno', 'status' => 'pending']);

        $this->actingAs($admin);

        $this->get('/admin/dashboard')->assertOk()->assertSee(route('documents.show', $selfie), false);
        $this->get('/admin/verify-documents')->assertOk()->assertSee('wa.me/52', false);
        $this->get('/admin/manage-profile-pictures')->assertOk();
        $this->get('/admin/contratos')->assertOk();
        $this->get(route('admin.contratos.assign', $contrato))->assertOk()->assertSee($vigilador->name);
        $this->get(route('admin.offer', $zona))->assertOk();
        $this->get('/admin/vigiladores')->assertOk();
    }

    public function test_profile_page_uses_local_placeholder(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/profile')
            ->assertOk()
            ->assertSee('avatar-placeholder.svg')
            ->assertDontSee('via.placeholder.com');
    }
}
