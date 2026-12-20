<?php

namespace Tests\Feature\Auth;

use App\Console\Commands\ConfigurarCorreo;
use App\Models\User;
use App\Notifications\ConfirmEmail;
use App\Rules\CorreoConDominioReal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Tests\TestCase;

/**
 * Pantallas de acceso en español, registro "Soy cliente / Soy guardia",
 * correos con dominio real, reenviar la confirmación y configurar el SMTP.
 */
class AccesoEnEspanolTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CorreoConDominioReal::$resolver = null;
        ConfigurarCorreo::$entrada = 'php://stdin';
        ConfigurarCorreo::$archivoEnv = null;
        parent::tearDown();
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'name' => 'Guardia Nuevo',
            'email' => 'guardia@correo-real.mx',
            'address' => 'Calle Dos 45, CDMX',
            'phone_number' => '55 8765 4321',
            'role' => 'vigilador',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $cambios);
    }

    public function test_entrar_esta_en_espanol_y_ofrece_registrarse(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Entrar')->assertSee('Correo electrónico')->assertSee('Recordarme en este dispositivo')
            ->assertSee('¿Olvidaste tu contraseña?')->assertSee('Regístrate')
            ->assertDontSee('Remember me')->assertDontSee('Forgot your password?')->assertDontSee('Log in');
    }

    public function test_el_registro_pide_elegir_cliente_o_guardia(): void
    {
        $this->get('/register')->assertOk()
            ->assertSee('Soy cliente')->assertSee('Soy guardia')->assertSee('Crear mi cuenta')
            ->assertDontSee('Already registered?')->assertDontSee('Vigilador</option>', false);

        $this->post('/register', $this->datos(['role' => '']))->assertSessionHasErrors('role');
        $this->post('/register', $this->datos(['role' => 'admin']))->assertSessionHasErrors('role');
    }

    public function test_rechaza_correos_con_dominio_que_no_existe(): void
    {
        config(['cuidapp.verificar_dominio_correo' => true]);
        CorreoConDominioReal::$resolver = fn (string $d) => $d === 'correo-real.mx';

        $this->post('/register', $this->datos(['email' => 'alguien@gmial.com']))
            ->assertSessionHasErrors(['email' => 'No encontramos el dominio @gmial.com. Revisa que esté bien escrito (por ejemplo, gmail.com o hotmail.com).']);
        $this->assertSame(0, User::count());

        NotificationFacade::fake();
        $this->post('/register', $this->datos())->assertRedirect('/login');
        $this->assertSame('vigilador', User::sole()->role);
    }

    public function test_el_correo_de_confirmacion_esta_en_espanol_y_dice_que_sigue(): void
    {
        NotificationFacade::fake();
        $this->post('/register', $this->datos())->assertRedirect('/login');
        $guardia = User::sole();

        NotificationFacade::assertSentTo($guardia, ConfirmEmail::class, function (ConfirmEmail $n) use ($guardia) {
            $correo = $n->toMail($guardia);

            return $correo->subject === 'Confirma tu correo para entrar a CuidApp'
                && $correo->actionText === 'Confirmar mi correo'
                && str_contains(implode(' ', $correo->outroLines), 'sube tus documentos');
        });
    }

    public function test_si_el_correo_no_sale_la_cuenta_queda_y_puede_pedir_otro_enlace(): void
    {
        NotificationFacade::shouldReceive('send')->andThrow(new \RuntimeException('SMTP caído'));

        $this->post('/register', $this->datos())
            ->assertRedirect('/login')->assertSessionHas('status');
        $this->assertTrue(User::where('email', 'guardia@correo-real.mx')->exists());
    }

    public function test_reenviar_confirmacion_manda_un_enlace_nuevo_sin_revelar_si_el_correo_existe(): void
    {
        NotificationFacade::fake();
        $pendiente = User::factory()->unconfirmed()->create(['email' => 'pendiente@correo-real.mx']);
        $pendiente->forceFill(['confirmation_token' => hash('sha256', 'viejo')])->save();
        $confirmado = User::factory()->create(['email' => 'listo@correo-real.mx']);

        $this->get(route('confirmacion.reenviar'))->assertOk()->assertSee('Reenviar confirmación');

        $mensaje = 'Si ese correo está registrado y falta confirmarlo, te mandamos un enlace nuevo. Revisa también la carpeta de spam.';
        $this->post(route('confirmacion.reenviar.store'), ['email' => 'pendiente@correo-real.mx'])->assertSessionHas('status', $mensaje);
        $this->post(route('confirmacion.reenviar.store'), ['email' => 'nadie@correo-real.mx'])->assertSessionHas('status', $mensaje);
        $this->post(route('confirmacion.reenviar.store'), ['email' => 'listo@correo-real.mx'])->assertSessionHas('status', $mensaje);

        NotificationFacade::assertSentTo($pendiente, ConfirmEmail::class);
        NotificationFacade::assertNotSentTo($confirmado, ConfirmEmail::class);
        $this->assertNotSame(hash('sha256', 'viejo'), $pendiente->fresh()->confirmation_token, 'El enlace anterior deja de servir.');
    }

    public function test_configurar_correo_escribe_el_env_sin_mostrar_la_contrasena(): void
    {
        $env = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($env, "APP_NAME=CuidApp\nMAIL_MAILER=log\nMAIL_PASSWORD=null\n");
        $entrada = tempnam(sys_get_temp_dir(), 'clave');
        file_put_contents($entrada, "cl'ave\$con\"raros\n");
        ConfigurarCorreo::$archivoEnv = $env;
        ConfigurarCorreo::$entrada = $entrada;

        $this->artisan('cuidapp:configurar-correo', ['buzon' => 'noreply@mostrodev.com', '--clave-stdin' => true])
            ->doesntExpectOutputToContain('raros')
            ->assertSuccessful();

        $contenido = file_get_contents($env);
        $this->assertStringContainsString("MAIL_MAILER='smtp'", $contenido);
        $this->assertStringContainsString("MAIL_HOST='smtp.hostinger.com'", $contenido);
        $this->assertStringContainsString("MAIL_PORT='465'", $contenido);
        $this->assertStringContainsString("MAIL_USERNAME='noreply@mostrodev.com'", $contenido);
        $this->assertSame(1, substr_count($contenido, 'MAIL_MAILER='));

        // El .env se lee igual que lo lee Laravel: la contraseña llega completa.
        $leido = \Dotenv\Dotenv::parse($contenido);
        $this->assertSame("cl'ave\$con\"raros", $leido['MAIL_PASSWORD']);
        $this->assertSame('CuidApp', $leido['MAIL_FROM_NAME']);

        // Sin --clave-stdin no pide la contraseña en pantalla.
        $this->artisan('cuidapp:configurar-correo', ['buzon' => 'noreply@mostrodev.com'])->assertFailed();
    }

    public function test_las_paginas_usan_el_icono_del_ojo_con_escudo(): void
    {
        foreach (['/', '/login', '/register'] as $url) {
            $this->get($url)->assertOk()->assertSee('favicon.svg', false)->assertSee('apple-touch-icon.png', false);
        }

        foreach (['favicon.ico', 'favicon.svg', 'apple-touch-icon.png', 'icon-192.png', 'icon-512.png', 'site.webmanifest'] as $archivo) {
            $this->assertFileExists(public_path($archivo));
        }
    }
}
