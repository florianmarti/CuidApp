<?php

namespace App\Services\Rondines;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Guarda una foto de evidencia en el disco privado: la original y la copia
 * estampada. Nunca en public/: las fotos solo se ven por rutas con permiso
 * o con firma.
 */
class FotoEvidencia
{
    public const DISCO = 'local';

    public function __construct(private EstampadorFotos $estampador) {}

    /** Huella sha256 del archivo tal como llegó. */
    public function huella(UploadedFile $foto): string
    {
        return hash_file('sha256', $foto->getRealPath());
    }

    /**
     * @param  list<string>  $lineas
     * @return array{original: string, estampada: string}
     */
    public function guardar(UploadedFile $foto, string $carpeta, array $lineas): array
    {
        $contenido = (string) file_get_contents($foto->getRealPath());

        try {
            $estampada = $this->estampador->estampar($contenido, $lineas);
        } catch (\RuntimeException) {
            throw ValidationException::withMessages(['foto' => 'No pudimos leer la foto. Tómala de nuevo.']);
        }

        $base = $carpeta.'/'.now()->format('Y/m').'/'.Str::uuid();
        $extension = $foto->guessExtension() ?: 'jpg';

        $disco = Storage::disk(self::DISCO);
        $disco->put($base.'-original.'.$extension, $contenido);
        $disco->put($base.'.jpg', $estampada);

        return ['original' => $base.'-original.'.$extension, 'estampada' => $base.'.jpg'];
    }

    /** Borra los archivos si algo falla después de guardarlos. */
    public function borrar(array $rutas): void
    {
        Storage::disk(self::DISCO)->delete(array_values($rutas));
    }
}
