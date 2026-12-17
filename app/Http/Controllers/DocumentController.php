<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Entrega documentos privados.
 *
 * Antes los documentos vivían en el disco "public": cualquiera que adivinara o
 * copiara la URL /storage/documents/xxx.jpg podía ver la INE de un vigilador sin
 * iniciar sesión. Ahora viven en storage/app/private y solo salen por esta ruta,
 * que primero pregunta a la DocumentPolicy si quien pide es el dueño o un admin.
 */
class DocumentController extends Controller
{
    public function show(Document $document)
    {
        Gate::authorize('view', $document);

        foreach ([Document::DISK, 'public'] as $disk) {
            if (Storage::disk($disk)->exists($document->storagePath())) {
                return Storage::disk($disk)->response($document->storagePath(), null, [
                    // Que el navegador no lo guarde en caché compartida.
                    'Cache-Control' => 'private, no-store',
                ]);
            }
        }

        abort(404);
    }
}
