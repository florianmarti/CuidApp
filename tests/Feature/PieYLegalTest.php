<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PieYLegalTest extends TestCase
{
    use RefreshDatabase;

    private function conDatosLegales(): void
    {
        config([
            'cuidapp.legal.responsable' => 'Responsable de prueba',
            'cuidapp.legal.domicilio' => 'Calle de prueba 1, CDMX',
            'cuidapp.legal.correo' => 'privacidad@ejemplo.test',
        ]);
    }

    public function test_el_pie_de_la_portada_es_como_el_de_los_otros_productos(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('CuidApp. Todos los derechos reservados.')
            ->assertSee('Producto desarrollado por')
            ->assertSee('https://www.mostrodev.com/?utm_source=cuidapp&amp;utm_medium=footer', false)
            ->assertSee('https://wa.me/525578501972?text=Hola%2C%20vengo%20de%20CuidApp%20y%20quiero%20un%20sistema%20as%C3%AD%20para%20mi%20negocio', false)
            ->assertSee('¿Necesitas un sistema así?')
            ->assertSee('Soporte');
    }

    public function test_las_pantallas_de_acceso_tambien_tienen_el_pie(): void
    {
        $this->get('/login')->assertOk()->assertSee('Producto desarrollado por');
        $this->get('/register')->assertOk()->assertSee('Producto desarrollado por');
    }

    public function test_sin_datos_legales_no_hay_paginas_ni_enlaces(): void
    {
        config(['cuidapp.legal.responsable' => null]);

        $this->get('/aviso-de-privacidad')->assertNotFound();
        $this->get('/terminos')->assertNotFound();
        $this->get('/')->assertDontSee('Aviso de Privacidad')->assertDontSee('Términos y Condiciones');
    }

    public function test_con_datos_legales_aparecen_las_paginas_y_sus_enlaces(): void
    {
        $this->conDatosLegales();

        $this->get('/')
            ->assertSee(route('legal.privacidad'), false)
            ->assertSee(route('legal.terminos'), false);

        $this->get('/aviso-de-privacidad')
            ->assertOk()
            ->assertSee('Responsable de prueba')
            ->assertSee('Calle de prueba 1, CDMX')
            ->assertSee('privacidad@ejemplo.test');

        $this->get('/terminos')
            ->assertOk()
            ->assertSee('no sustituye al 911', false);
    }

    public function test_sin_whatsapp_no_hay_enlace_de_soporte(): void
    {
        config(['cuidapp.whatsapp_ventas' => null]);

        $this->get('/login')->assertDontSee('Soporte');
    }
}
