<?php

namespace App\Support;

/**
 * Cuentas de distancia sobre la Tierra, sin servicios externos.
 *
 * Para distancias de calle (cientos de metros) basta con:
 * - haversine para la distancia entre dos puntos, y
 * - una proyección plana local para la distancia de un punto a un segmento.
 * El error de tratar la Tierra como plana en 150 m es de milímetros.
 */
class Geo
{
    private const RADIO_TIERRA_M = 6371000;

    /** Distancia en metros entre dos coordenadas (fórmula de haversine). */
    public static function distanciaMetros(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::RADIO_TIERRA_M * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Distancia en metros de un punto P al segmento A-B (la calle del tramo).
     * Si la proyección cae fuera del segmento, se mide al extremo más cercano.
     */
    public static function distanciaASegmentoMetros(
        float $lat, float $lng,
        float $latA, float $lngA,
        float $latB, float $lngB,
    ): float {
        // Pasamos a metros en un plano centrado en A.
        $metrosPorGradoLat = 111320;
        $metrosPorGradoLng = 111320 * cos(deg2rad($latA));

        $bx = ($lngB - $lngA) * $metrosPorGradoLng;
        $by = ($latB - $latA) * $metrosPorGradoLat;
        $px = ($lng - $lngA) * $metrosPorGradoLng;
        $py = ($lat - $latA) * $metrosPorGradoLat;

        $largo2 = $bx * $bx + $by * $by;
        if ($largo2 == 0.0) {
            return sqrt($px * $px + $py * $py);
        }

        // t = qué tan lejos sobre el segmento cae la proyección (0 = A, 1 = B).
        $t = max(0, min(1, ($px * $bx + $py * $by) / $largo2));
        $dx = $px - $t * $bx;
        $dy = $py - $t * $by;

        return sqrt($dx * $dx + $dy * $dy);
    }
}
