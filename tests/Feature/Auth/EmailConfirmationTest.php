<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_hashed_token_confirms_the_account(): void
    {
        $user = User::factory()->unconfirmed()->create();
        $user->forceFill(['confirmation_token' => hash('sha256', 'token-en-claro')])->save();

        $this->get('/confirm-email/token-en-claro')->assertRedirect('/login');

        $this->assertTrue($user->fresh()->is_confirmed);
        $this->assertNull($user->fresh()->confirmation_token);
    }

    public function test_accounts_created_before_phase_0_still_confirm_with_plain_token(): void
    {
        $user = User::factory()->unconfirmed()->create();
        $user->forceFill(['confirmation_token' => 'token-viejo'])->save();

        $this->get('/confirm-email/token-viejo');

        $this->assertTrue($user->fresh()->is_confirmed);
    }

    public function test_a_wrong_token_does_nothing(): void
    {
        $user = User::factory()->unconfirmed()->create();
        $user->forceFill(['confirmation_token' => hash('sha256', 'bueno')])->save();

        $this->get('/confirm-email/malo')->assertSessionHas('error');

        $this->assertFalse($user->fresh()->is_confirmed);
    }

    public function test_unconfirmed_users_cannot_log_in(): void
    {
        $user = User::factory()->unconfirmed()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
    }
}
