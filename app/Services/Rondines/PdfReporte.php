<?php

namespace App\Services\Rondines;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Convierte el reporte en PDF con dompdf.
 *
 * dompdf no ejecuta JavaScript, así que no puede dibujar el mapa de Leaflet:
 * en el PDF va una tabla de puntos con sus coordenadas. Las fotos de los
 * incidentes van incrustadas en miniatura (base64) para que el PDF no
 * dependa de ninguna URL.
 */
class PdfReporte
{
    public function __construct(private EstampadorFotos $estampador) {}

    public function descargar(array $reporte): Response
    {
        $disco = Storage::disk(FotoEvidencia::DISCO);

        $miniaturas = [];
        foreach ($reporte['incidentes'] as $incidente) {
            if ($incidente->foto_path && $disco->exists($incidente->foto_path)) {
                try {
                    $miniaturas[$incidente->id] = 'data:image/jpeg;base64,'.base64_encode(
                        $this->estampador->miniatura($disco->get($incidente->foto_path), 420)
                    );
                } catch (\RuntimeException) {
                    // Foto dañada: el incidente sale sin miniatura.
                }
            }
        }

        $nombre = 'reporte-'.Str::slug($reporte['zona']->name).'-'.$reporte['desde']->format('Y-m-d').'-al-'.$reporte['hasta']->format('Y-m-d').'.pdf';

        return Pdf::loadView('reportes.pdf', $reporte + ['miniaturas' => $miniaturas])
            ->setPaper('letter')
            ->download($nombre);
    }
}
