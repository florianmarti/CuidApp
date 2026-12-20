<?php

namespace Tests\Feature;

use App\Models\Contrato;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Estos tests cubren el hueco más grave de la auditoría: antes cualquier usuario
 * con sesión podía aceptar, rechazar o marcar turno en contratos que no eran suyos.
 */
class ContratoAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function offeredContract(User $vigilador, array $attrs = []): Contrato
    {
        $vecino = User::factory()->create();
        $zona = Zona::create(['name' => 'Zona Norte', 'user_id' => $vecino->id]);

        return Contrato::create(array_merge([
            'zona_id' => $zona->id,
            'vigilador_id' => $vigilador->id,
            'type' => 'Nocturno',
            'status' => 'offered',
            'start_date' => now()->addDay(),
            'end_date' => now()->addMonth(),
        ], $attrs));
    }

    public function test_the_offered_vigilador_can_accept(): void
    {
        $vigilador = User::factory()->vigilador()->create();
        $contrato = $this->offeredContract($vigilador);

        $this->actingAs($vigilador)->post(route('vigilador.accept', $contrato))->assertRedirect('/dashboard');

        $this->assertSame('active', $contrato->fresh()->status);
    }

    public function test_another_vigilador_cannot_accept_someone_elses_offer(): void
    {
        $contrato = $this->offeredContract(User::factory()->vigilador()->create());
        $intruso = User::factory()->vigilador()->create();

        $this->actingAs($intruso)->post(route('vigilador.accept', $contrato))->assertForbidden();

        $this->assertSame('offered', $contrato->fresh()->status);
    }

    public function test_a_neighbor_cannot_accept_an_offer(): void
    {
        $contrato = $this->offeredContract(User::factory()->vigilador()->create());

        $this->actingAs(User::factory()->create())->post(route('vigilador.accept', $contrato))->assertForbidden();
    }

    public function test_another_vigilador_cannot_reject_someone_elses_offer(): void
    {
        $contrato = $this->offeredContract(User::factory()->vigilador()->create());

        $this->actingAs(User::factory()->vigilador()->create())
            ->post(route('vigilador.reject', $contrato))
            ->assertForbidden();

        $this->assertDatabaseHas('contratos', ['id' => $contrato->id, 'status' => 'offered']);
    }

    public function test_rejecting_keeps_the_same_contract_and_returns_it_to_pending(): void
    {
        User::factory()->admin()->create();
        $vigilador = User::factory()->vigilador()->create();
        $contrato = $this->offeredContract($vigilador);

        $this->actingAs($vigilador)->post(route('vigilador.reject', $contrato))->assertRedirect('/dashboard');

        $contrato->refresh();
        $this->assertSame('pending', $contrato->status);
        $this->assertNull($contrato->vigilador_id);
        $this->assertSame(1, (int) $vigilador->fresh()->rejection_count);
        $this->assertSame(1, Contrato::count());
    }

    public function test_rejecting_works_even_without_an_admin(): void
    {
        $vigilador = User::factory()->vigilador()->create();
        $contrato = $this->offeredContract($vigilador);

        $this->actingAs($vigilador)->post(route('vigilador.reject', $contrato))->assertRedirect('/dashboard');
    }

    public function test_an_offer_already_answered_cannot_be_accepted_again(): void
    {
        $vigilador = User::factory()->vigilador()->create();
        $contrato = $this->offeredContract($vigilador, ['status' => 'finished']);

        $this->actingAs($vigilador)->post(route('vigilador.accept', $contrato))->assertForbidden();
    }

    public function test_the_old_switch_only_sends_the_assigned_vigilador_to_mi_turno(): void
    {
        $vigilador = User::factory()->vigilador()->create();
        $contrato = $this->offeredContract($vigilador, ['status' => 'active']);

        $this->actingAs(User::factory()->vigilador()->create())
            ->post(route('vigilador.toggle-working', $contrato))
            ->assertForbidden();

        // El switch ya no cambia el estado: manda a Mi turno, donde la entrada
        // se marca con la ubicación (ver Turnos\TurnoTest).
        $this->actingAs($vigilador)->post(route('vigilador.toggle-working', $contrato))->assertRedirect(route('mi-turno'));
        $this->assertFalse($contrato->fresh()->is_working);
    }

    public function test_admin_cannot_offer_to_a_vigilador_without_approved_documents(): void
    {
        $admin = User::factory()->admin()->create();
        $sinDocs = User::factory()->create(['role' => 'vigilador']);
        $vecino = User::factory()->create();
        $zona = Zona::create(['name' => 'Zona Sur', 'user_id' => $vecino->id]);
        $contrato = Contrato::create(['zona_id' => $zona->id, 'type' => 'Diurno', 'status' => 'pending']);

        $this->actingAs($admin)->post(route('admin.contratos.store', $contrato), [
            'vigilador_id' => $sinDocs->id,
            'type' => 'Diurno',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ])->assertSessionHas('error');

        $this->assertSame('pending', $contrato->fresh()->status);
    }

    public function test_admin_cannot_offer_a_contract_to_a_neighbor(): void
    {
        $admin = User::factory()->admin()->create();
        $vecino = User::factory()->create();
        $zona = Zona::create(['name' => 'Zona Sur', 'user_id' => $vecino->id]);

        $this->actingAs($admin)->post(route('admin.offer.store', $zona), [
            'vigilador_id' => $vecino->id,
            'type' => 'Diurno',
        ])->assertSessionHas('error');

        $this->assertSame(0, Contrato::count());
    }

    public function test_requesting_a_vigilador_without_a_zone_does_not_crash(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('zonas.contract.store'), ['type' => 'Nocturno'])
            ->assertRedirect(route('zonas.create'));
    }

    public function test_a_user_cannot_create_a_second_zone_with_a_direct_post(): void
    {
        $vecino = User::factory()->create();
        Zona::create(['name' => 'Primera', 'user_id' => $vecino->id]);

        $this->actingAs($vecino)->post(route('zonas.store'), ['name' => 'Segunda']);

        $this->assertSame(1, Zona::where('user_id', $vecino->id)->count());
    }

    public function test_non_admins_cannot_open_admin_pages(): void
    {
        $this->actingAs(User::factory()->vigilador()->create())->get('/admin/dashboard')->assertRedirect('/dashboard');
        $this->actingAs(User::factory()->create())->get('/admin/contratos')->assertRedirect('/dashboard');
    }

    public function test_the_test_route_is_gone(): void
    {
        $this->actingAs(User::factory()->create())->get('/test')->assertNotFound();
    }
}
