<?php

namespace Tests\Feature\Auth;

use App\Models\Notification;
use App\Models\User;
use App\Notifications\ConfirmEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Vecina de Prueba',
            'email' => 'vecina@example.com',
            'address' => 'Calle Uno 123, CDMX',
            'phone_number' => '55 1234 5678',
            'role' => 'user',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertStatus(200);
    }

    public function test_new_users_register_and_must_confirm_their_email(): void
    {
        NotificationFacade::fake();
        $admin = User::factory()->admin()->create();

        $response = $this->post('/register', $this->validData());

        // CuidApp no inicia sesión al registrarse: primero hay que confirmar el correo.
        $this->assertGuest();
        $response->assertRedirect('/login');

        $user = User::where('email', 'vecina@example.com')->firstOrFail();
        $this->assertSame('+525512345678', $user->phone_number);
        $this->assertSame('user', $user->role);
        $this->assertFalse($user->is_confirmed);

        // El token se guarda como hash, nunca en claro.
        $sentToken = null;
        NotificationFacade::assertSentTo($user, ConfirmEmail::class, function ($n) use (&$sentToken) {
            $sentToken = $n->token;

            return true;
        });
        $this->assertSame(hash('sha256', $sentToken), $user->confirmation_token);

        $this->assertTrue(Notification::where('user_id', $admin->id)->where('message', 'like', '%Vecina de Prueba%')->exists());
    }

    public function test_nobody_can_register_as_admin(): void
    {
        $this->post('/register', $this->validData(['role' => 'admin']))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'vecina@example.com']);
    }

    public function test_phone_must_be_a_mexican_ten_digit_number(): void
    {
        $this->post('/register', $this->validData(['phone_number' => '12345']))
            ->assertSessionHasErrors('phone_number');
    }

    public function test_the_same_phone_cannot_register_twice_in_different_formats(): void
    {
        User::factory()->create(['phone_number' => '+525512345678']);

        $this->post('/register', $this->validData(['phone_number' => '(55) 1234-5678']))
            ->assertSessionHasErrors('phone_number');
    }
}
