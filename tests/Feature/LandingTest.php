<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\SolicitudDemo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Portada pública: textos clave, aviso del 911 y la solicitud de demo.
 */
class LandingTest extends TestCase
{
    use RefreshDatabase;

    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Ana López',
            'empresa' => 'Seguridad Ejemplo',
            'perfil' => 'empresa_seguridad',
            'telefono' => '55 1234 5678',
            'email' => 'ana@example.com',
            'guardias' => '6-20',
            'mensaje' => 'Tenemos 3 predios.',
        ], $cambios);
    }

    public function test_la_portada_muestra_propuesta_pasos_y_llamadas_a_la_accion(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('El rondín que tu cliente sí puede ver.')
            ->assertSee('Cómo funciona')
            ->assertSee('Lo que nos preguntan.')
            ->assertSee('Solicitar demo')
            ->assertSee(route('demo.store'), false);
    }

    public function test_la_portada_invita_a_registrarse_como_cliente(): void
    {
        $this->get('/')
            ->assertSee('Regístrate como cliente.')
            ->assertSee('Confirma tu correo')
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_con_sesion_iniciada_la_portada_lleva_al_panel_y_no_al_registro(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Mi panel')
            ->assertDontSee('href="'.route('register').'"', false);
    }

    public function test_el_pie_dice_desarrollado_por_mostrodev_con_enlace(): void
    {
        $this->get('/')->assertSee('Producto desarrollado por')->assertSee('href="https://www.mostrodev.com/?utm_source=cuidapp', false);
    }

    public function test_sin_foto_subida_la_franja_no_pide_una_imagen(): void
    {
        $this->get('/')->assertDontSee('portada-guardia.jpg');
    }

    public function test_la_portada_conserva_el_aviso_del_911(): void
    {
        $this->get('/')->assertSee('Llama al 911')->assertSee('no es un servicio de emergencias');
    }

    public function test_los_numeros_de_la_maqueta_estan_marcados_como_ejemplo(): void
    {
        $this->get('/')->assertSee('Datos de demostración')->assertSee('Ejemplo');
    }

    public function test_el_boton_de_whatsapp_usa_el_numero_configurado(): void
    {
        config(['cuidapp.whatsapp_ventas' => '525578501972']);

        $this->get('/')->assertSee('https://wa.me/525578501972?text=', false);
    }

    public function test_sin_numero_configurado_no_hay_boton_de_whatsapp(): void
    {
        config(['cuidapp.whatsapp_ventas' => '']);

        $this->get('/')->assertOk()->assertDontSee('wa.me/', false);
    }

    public function test_solicitar_demo_guarda_y_avisa_a_los_admins(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post(route('demo.store'), $this->datosValidos())
            ->assertRedirect(route('home').'#demo')
            ->assertSessionHas('demo_enviada', true);

        $solicitud = SolicitudDemo::sole();
        $this->assertSame('+525512345678', $solicitud->telefono);
        $this->assertSame('Seguridad Ejemplo', $solicitud->empresa);
        $this->assertFalse($solicitud->atendida);

        $aviso = Notification::where('user_id', $admin->id)->sole();
        $this->assertStringContainsString('Ana López', $aviso->message);
        $this->assertSame($solicitud->id, $aviso->data['solicitud_demo_id']);
    }

    public function test_despues_de_enviar_se_ve_la_confirmacion(): void
    {
        $this->followingRedirects()
            ->post(route('demo.store'), $this->datosValidos())
            ->assertSee('Recibimos tu solicitud');
    }

    public function test_valida_nombre_telefono_y_perfil(): void
    {
        $this->from('/')->post(route('demo.store'), $this->datosValidos([
            'nombre' => '', 'telefono' => '123', 'perfil' => 'hacker',
        ]))->assertRedirect('/')
            ->assertSessionHasErrorsIn('demo', ['nombre', 'telefono', 'perfil']);

        $this->assertSame(0, SolicitudDemo::count());
    }

    public function test_los_campos_opcionales_pueden_ir_vacios(): void
    {
        $this->post(route('demo.store'), $this->datosValidos([
            'empresa' => '', 'email' => '', 'guardias' => '', 'mensaje' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, SolicitudDemo::count());
    }

    public function test_la_trampa_para_bots_no_guarda_nada(): void
    {
        $this->post(route('demo.store'), $this->datosValidos(['sitio_web' => 'http://spam.example']))
            ->assertRedirect(route('home').'#demo');

        $this->assertSame(0, SolicitudDemo::count());
    }

    public function test_limita_los_envios_por_minuto(): void
    {
        RateLimiter::clear('');
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('demo.store'), $this->datosValidos())->assertRedirect();
        }
        $this->post(route('demo.store'), $this->datosValidos())->assertStatus(429);
    }

    public function test_el_admin_ve_y_atiende_las_solicitudes(): void
    {
        $admin = User::factory()->admin()->create();
        $solicitud = SolicitudDemo::create($this->datosValidos(['telefono' => '+525512345678']));

        $this->actingAs($admin)->get(route('admin.solicitudes.index'))
            ->assertOk()
            ->assertSee('Ana López')
            ->assertSee('wa.me/525512345678', false);

        $this->actingAs($admin)->post(route('admin.solicitudes.atender', $solicitud))->assertRedirect();
        $this->assertTrue($solicitud->fresh()->atendida);
    }

    public function test_quien_no_es_admin_no_ve_las_solicitudes(): void
    {
        $solicitud = SolicitudDemo::create($this->datosValidos(['telefono' => '+525512345678']));

        $this->get(route('admin.solicitudes.index'))->assertRedirect(route('login'));
        // El middleware "admin" saca al que no es admin (redirige, como en el resto del panel).
        $this->actingAs(User::factory()->create())->get(route('admin.solicitudes.index'))
            ->assertRedirect()->assertDontSee('Ana López');
        $this->actingAs(User::factory()->create())->post(route('admin.solicitudes.atender', $solicitud))->assertRedirect();
        $this->assertFalse($solicitud->fresh()->atendida);
    }
}
