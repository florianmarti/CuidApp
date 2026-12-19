<?php

namespace App\Http\Controllers;

use App\Models\ReporteCompartido;
use App\Services\Rondines\GeneradorReporte;
use App\Services\Rondines\PdfReporte;
use App\Services\Rondines\RespuestaEvidencia;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * El reporte que ve el dueño del predio sin cuenta, desde WhatsApp.
 *
 * Dos candados:
 * 1. La firma de la URL: si alguien cambia una letra (el predio, el periodo,
 *    la foto), la firma deja de coincidir y responde 403.
 * 2. El registro en reportes_compartidos: aunque la firma sea buena, si el
 *    admin anuló el enlace o ya venció, responde 410 ("ya no existe").
 */
class ReportePublicoController extends Controller
{
    public function show(Request $request, ReporteCompartido $reporte, GeneradorReporte $generador)
    {
        $this->revisar($request, $reporte);

        return view('reportes.publico', [
            'reporte' => $generador->generar($reporte->zona, $reporte->desde->format('Y-m-d'), $reporte->hasta->format('Y-m-d')),
            'enlace' => $reporte,
            'urlFoto' => fn (string $tipo, $registro, string $version = 'miniatura') => $reporte->url('reportes.publico.foto', ['tipo' => $tipo, 'id' => $registro->id, 'version' => $version]),
            'urlPdf' => $reporte->url('reportes.publico.pdf'),
        ]);
    }

    public function pdf(Request $request, ReporteCompartido $reporte, GeneradorReporte $generador, PdfReporte $pdf)
    {
        $this->revisar($request, $reporte);

        return $pdf->descargar($generador->generar($reporte->zona, $reporte->desde->format('Y-m-d'), $reporte->hasta->format('Y-m-d')));
    }

    public function foto(Request $request, ReporteCompartido $reporte, string $tipo, int $id, RespuestaEvidencia $respuesta)
    {
        $this->revisar($request, $reporte);

        $registro = RespuestaEvidencia::buscar($tipo, $id);

        // La foto debe ser de ESTE predio y de ESTE periodo; si no, 404
        // (no confirmamos que exista).
        $tz = config('cuidapp.zona_horaria');
        $inicio = CarbonImmutable::parse($reporte->desde->format('Y-m-d'), $tz)->startOfDay();
        $fin = CarbonImmutable::parse($reporte->hasta->format('Y-m-d'), $tz)->addDay()->startOfDay();
        abort_unless(
            (int) $registro->zona_id === (int) $reporte->zona_id
                && $registro->registrado_en->gte($inicio) && $registro->registrado_en->lt($fin),
            404
        );

        // La original (sin franja) es solo para el admin.
        $version = $request->query('version') === 'miniatura' ? 'miniatura' : 'estampada';

        return $respuesta->responder($registro, $version);
    }

    private function revisar(Request $request, ReporteCompartido $reporte): void
    {
        abort_unless(URL::hasCorrectSignature($request), 403, 'Enlace no válido.');

        if (! URL::signatureHasNotExpired($request) || ! $reporte->vigente()) {
            abort(response()->view('reportes.no-disponible', ['empresa' => config('cuidapp.empresa_nombre')], 410));
        }
    }
}
