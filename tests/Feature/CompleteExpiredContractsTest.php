<?php

namespace Tests\Feature;

use App\Models\Contrato;
use App\Models\Notification;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompleteExpiredContractsTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_contracts_end_as_finished_and_everyone_is_told(): void
    {
        $admins = User::factory()->admin()->count(2)->create();
        $vecino = User::factory()->create();
        $zona = Zona::create(['name' => 'Zona Centro', 'user_id' => $vecino->id]);
        $vencido = Contrato::create([
            'zona_id' => $zona->id, 'vigilador_id' => User::factory()->vigilador()->create()->id,
            'type' => 'Nocturno', 'status' => 'active', 'is_working' => true,
            'start_date' => now()->subMonth(), 'end_date' => now()->subDay(),
        ]);
        $vigente = Contrato::create([
            'zona_id' => $zona->id, 'type' => 'Diurno', 'status' => 'active',
            'start_date' => now()->subDay(), 'end_date' => now()->addMonth(),
        ]);

        $this->artisan('contracts:complete-expired')->assertSuccessful();

        $this->assertSame('finished', $vencido->fresh()->status);
        $this->assertFalse($vencido->fresh()->is_working);
        $this->assertSame('active', $vigente->fresh()->status);

        foreach ($admins as $admin) {
            $this->assertTrue(Notification::where('user_id', $admin->id)->where('contrato_id', $vencido->id)->exists());
        }
        $this->assertTrue(Notification::where('user_id', $vecino->id)->where('contrato_id', $vencido->id)->exists());
    }
}
