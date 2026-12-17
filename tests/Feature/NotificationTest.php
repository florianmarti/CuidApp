<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function notify(User $user, string $message = 'Hola'): Notification
    {
        return Notification::create(['user_id' => $user->id, 'message' => $message, 'read' => false]);
    }

    public function test_dashboard_shows_the_users_notifications(): void
    {
        $user = User::factory()->create();
        $this->notify($user, 'Tu vigilador aceptó');

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Tu vigilador aceptó');
    }

    public function test_a_user_cannot_mark_someone_elses_notification(): void
    {
        $ajena = $this->notify(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->patch(route('notifications.read', $ajena))
            ->assertForbidden();

        $this->assertFalse($ajena->fresh()->read);
    }

    public function test_mark_all_as_read_only_touches_my_notifications(): void
    {
        $yo = User::factory()->create();
        $otro = User::factory()->create();
        $mia = $this->notify($yo);
        $ajena = $this->notify($otro);

        $this->actingAs($yo)->post(route('notifications.markAllRead'))->assertRedirect();

        $this->assertTrue($mia->fresh()->read);
        $this->assertFalse($ajena->fresh()->read);
    }

    public function test_delete_all_only_deletes_my_notifications(): void
    {
        $yo = User::factory()->create();
        $ajena = $this->notify(User::factory()->create());
        $this->notify($yo);

        $this->actingAs($yo)->post(route('notifications.deleteAll'))->assertRedirect();

        $this->assertSame(0, Notification::where('user_id', $yo->id)->count());
        $this->assertModelExists($ajena);
    }

    public function test_dashboard_and_contract_page_say_this_is_not_an_emergency_service(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertSee('Llama al 911');
        $this->actingAs($user)->get('/zonas/contract')->assertSee('Llama al 911');
    }
}
