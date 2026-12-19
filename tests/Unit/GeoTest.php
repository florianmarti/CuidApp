<?php

namespace Tests\Unit;

use App\Support\Geo;
use PHPUnit\Framework\TestCase;

class GeoTest extends TestCase
{
    public function test_la_distancia_entre_un_punto_y_si_mismo_es_cero(): void
    {
        $this->assertSame(0.0, Geo::distanciaMetros(19.4326, -99.1332, 19.4326, -99.1332));
    }

    public function test_un_milesimo_de_grado_de_latitud_son_unos_111_metros(): void
    {
        $this->assertEqualsWithDelta(111.2, Geo::distanciaMetros(19.4326, -99.1332, 19.4336, -99.1332), 0.5);
    }

    public function test_distancia_real_zocalo_a_bellas_artes(): void
    {
        // Zócalo → Palacio de Bellas Artes: alrededor de 1.1 km en línea recta.
        $d = Geo::distanciaMetros(19.4326, -99.1332, 19.4352, -99.1412);
        $this->assertGreaterThan(800, $d);
        $this->assertLessThan(1100, $d);
    }
}
