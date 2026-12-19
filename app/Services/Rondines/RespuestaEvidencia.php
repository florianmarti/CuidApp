<?php

namespace App\Services\Rondines;

use App\Models\Incidente;
use App\Models\Rondin;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Entrega una foto de evidencia desde el disco privado.
 *
 * Quién puede pedirla lo deciden las rutas (admin con sesión, o enlace
 * firmado del reporte). Aquí solo se lee el archivo y se responde.
 *
 * version: "estampada" (la que se muestra), "miniatura" (para listas)
 * u "original" (la evidencia tal como llegó, solo para el admin).
 */
class RespuestaEvidencia
{
    public const TIPOS = ['rondin' => Rondin::class, 'incidente' => Incidente::class];

    public function __construct(private EstampadorFotos $estampador) {}

    public static function buscar(string $tipo, int $id): Rondin|Incidente
    {
        abort_unless(isset(self::TIPOS[$tipo]), 404);

        return self::TIPOS[$tipo]::findOrFail($id);
    }

    public function responder(Rondin|Incidente $registro, string $version = 'estampada'): Response
    {
        $disco = Storage::disk(FotoEvidencia::DISCO);
        $ruta = $version === 'original' ? $registro->foto_original_path : $registro->foto_path;
        abort_unless($ruta && $disco->exists($ruta), 404);

        $cabeceras = [
            // privada: ningún proxy intermedio debe guardar copia.
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($version === 'miniatura') {
            return response($this->estampador->miniatura($disco->get($ruta)), 200, $cabeceras + ['Content-Type' => 'image/jpeg']);
        }

        return $disco->response($ruta, null, $cabeceras);
    }
}
