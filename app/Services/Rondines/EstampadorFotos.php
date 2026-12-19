<?php

namespace App\Services\Rondines;

use RuntimeException;

/**
 * Escribe sobre la foto una franja con quién, cuándo y dónde.
 *
 * Se hace en el servidor (no en el celular) para que nadie pueda editar los
 * datos antes de enviar: lo que queda impreso es lo que el servidor validó,
 * con la hora del servidor.
 *
 * Usa GD, que viene con PHP. Las letras básicas de GD no tienen acentos ni ñ,
 * por eso se dibuja con una fuente TrueType (DejaVu Sans, en resources/fonts).
 */
class EstampadorFotos
{
    private const ANCHO_MAX = 1600;

    /**
     * @param  string  $contenido  bytes de la imagen original
     * @param  list<string>  $lineas  texto de la franja, una línea por renglón
     * @return string bytes JPEG con la franja
     */
    public function estampar(string $contenido, array $lineas): string
    {
        $original = @imagecreatefromstring($contenido);
        if ($original === false) {
            throw new RuntimeException('La foto no es una imagen válida.');
        }

        $imagen = $this->reducir($this->enderezar($original, $contenido));
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);

        // Tamaño de letra proporcional al ancho, para que se lea igual en
        // fotos chicas y grandes.
        $tamano = max(11, (int) round($ancho / 55));
        $interlineado = (int) round($tamano * 1.6);
        $relleno = (int) round($tamano * 0.8);
        $altoFranja = $relleno * 2 + $interlineado * count($lineas);

        // Franja negra semitransparente abajo (alfa 0 = opaco, 127 = transparente).
        imagealphablending($imagen, true);
        $fondo = imagecolorallocatealpha($imagen, 0, 0, 0, 35);
        imagefilledrectangle($imagen, 0, $alto - $altoFranja, $ancho, $alto, $fondo);

        $blanco = imagecolorallocate($imagen, 255, 255, 255);
        $fuente = config('cuidapp.rondines.fuente');
        $y = $alto - $altoFranja + $relleno + $tamano;

        foreach ($lineas as $linea) {
            imagettftext($imagen, $tamano, 0, $relleno, $y, $blanco, $fuente, $linea);
            $y += $interlineado;
        }

        ob_start();
        imagejpeg($imagen, null, 82);
        $jpeg = (string) ob_get_clean();
        imagedestroy($imagen);

        return $jpeg;
    }

    /** Copia más chica de una foto (para el PDF), sin franja nueva. */
    public function miniatura(string $contenido, int $ancho = 480): string
    {
        $original = @imagecreatefromstring($contenido);
        if ($original === false) {
            throw new RuntimeException('La foto no es una imagen válida.');
        }
        $chica = imagescale($original, min($ancho, imagesx($original)));
        imagedestroy($original);

        ob_start();
        imagejpeg($chica, null, 75);
        $jpeg = (string) ob_get_clean();
        imagedestroy($chica);

        return $jpeg;
    }

    /**
     * Los celulares guardan la foto "acostada" y anotan en el EXIF cómo
     * girarla. El navegador ya la endereza al comprimirla, pero si llega sin
     * comprimir (por ejemplo, sin JavaScript), la giramos aquí.
     */
    private function enderezar(\GdImage $imagen, string $contenido): \GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($contenido, "\xFF\xD8")) {
            return $imagen;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contenido));
        $grados = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($grados === 0) {
            return $imagen;
        }

        $girada = imagerotate($imagen, $grados, 0);
        imagedestroy($imagen);

        return $girada;
    }

    /** Si la foto es más ancha que 1600 px, la reduce; el navegador ya debió hacerlo. */
    private function reducir(\GdImage $imagen): \GdImage
    {
        if (imagesx($imagen) <= self::ANCHO_MAX) {
            return $imagen;
        }

        $reducida = imagescale($imagen, self::ANCHO_MAX);
        imagedestroy($imagen);

        return $reducida;
    }
}
