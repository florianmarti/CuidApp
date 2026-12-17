<?php

namespace App\Console\Commands;

use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Mueve los documentos subidos antes de la Fase 0 del disco público al privado.
 *
 * Se corre UNA vez en el servidor después de desplegar:
 *   php artisan documents:move-to-private
 *
 * Es seguro correrlo de nuevo: si un archivo ya está en el disco privado, lo salta.
 */
class MoveDocumentsToPrivate extends Command
{
    protected $signature = 'documents:move-to-private {--dry-run : Solo muestra qué movería}';

    protected $description = 'Mueve los documentos de storage/app/public a storage/app/private';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk(Document::DISK);
        $moved = 0;
        $missing = 0;

        Document::query()->each(function (Document $document) use ($public, $private, &$moved, &$missing) {
            $path = $document->storagePath();

            if ($private->exists($path)) {
                return;
            }

            if (! $public->exists($path)) {
                $missing++;
                $this->warn("Documento {$document->id}: no se encontró el archivo.");

                return;
            }

            if (! $this->option('dry-run')) {
                $private->put($path, $public->get($path));
                $public->delete($path);
            }

            $moved++;
        });

        $verb = $this->option('dry-run') ? 'Se moverían' : 'Se movieron';
        $this->info("{$verb} {$moved} documentos. Sin archivo: {$missing}.");

        return self::SUCCESS;
    }
}
