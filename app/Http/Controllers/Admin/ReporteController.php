<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReporteCompartido;
use App\Models\Zona;
use App\Services\Rondines\GeneradorReporte;
use App\Services\Rondines\PdfReporte;
use App\Services\Rondines\RespuestaEvidencia;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Reporte semanal para el dueño del predio, visto por el admin.
 * Desde aquí también se crea el enlace público que se manda por WhatsApp.
 */
class ReporteController extends Controller
{
    public function index(Request $request, GeneradorReporte $generador)
    {
        $zonas = Zona::orderBy('name')->get();
        [$desde, $hasta] = $this->periodo($request);

        $zona = $request->filled('zona_id') ? Zona::find($request->integer('zona_id')) : null;
        $reporte = $zona ? $generador->generar($zona, $desde, $hasta) : null;

        $enlaces = $zona
            ? ReporteCompartido::where('zona_id', $zona->id)->latest()->limit(10)->get()
            : collect();

        return view('admin.reportes.index', [
            'zonas' => $zonas,
            'zona' => $zona,
            'desde' => $desde,
            'hasta' => $hasta,
            'reporte' => $reporte,
            'enlaces' => $enlaces,
            'urlFoto' => fn (string $tipo, $registro, string $version = 'miniatura') => route('admin.evidencias', [$tipo, $registro->id, 'version' => $version]),
            'urlPdf' => $zona ? route('admin.reportes.pdf', ['zona_id' => $zona->id, 'desde' => $desde, 'hasta' => $hasta]) : null,
        ]);
    }

    public function pdf(Request $request, GeneradorReporte $generador, PdfReporte $pdf)
    {
        $zona = Zona::findOrFail($request->integer('zona_id'));
        [$desde, $hasta] = $this->periodo($request);

        return $pdf->descargar($generador->generar($zona, $desde, $hasta));
    }

    public function compartir(Request $request)
    {
        $datos = $request->validate([
            'zona_id' => ['required', 'exists:zonas,id'],
            'desde' => ['required', 'date_format:Y-m-d'],
            'hasta' => ['required', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);

        $enlace = new ReporteCompartido;
        $enlace->forceFill([
            'uuid' => (string) Str::uuid(),
            'zona_id' => $datos['zona_id'],
            'creado_por' => $request->user()->id,
            'desde' => $datos['desde'],
            'hasta' => $datos['hasta'],
            'expira_en' => now()->addDays((int) config('cuidapp.rondines.dias_enlace_reporte')),
        ])->save();

        return redirect()
            ->route('admin.reportes.index', ['zona_id' => $datos['zona_id'], 'desde' => $datos['desde'], 'hasta' => $datos['hasta']])
            ->with('status', 'Enlace creado. Cópialo o mándalo por WhatsApp; vence en '.config('cuidapp.rondines.dias_enlace_reporte').' días.');
    }

    public function revocar(ReporteCompartido $reporte)
    {
        $reporte->forceFill(['revocado_en' => now()])->save();

        return back()->with('status', 'Enlace anulado. Quien lo abra verá que ya no está disponible.');
    }

    /** Foto de evidencia para el admin (incluida la original sin franja). */
    public function evidencia(Request $request, string $tipo, int $id, RespuestaEvidencia $respuesta)
    {
        $version = in_array($request->query('version'), ['original', 'miniatura'], true) ? $request->query('version') : 'estampada';

        return $respuesta->responder(RespuestaEvidencia::buscar($tipo, $id), $version);
    }

    /** Por defecto, los últimos 7 días (hoy incluido) en hora de CDMX. */
    private function periodo(Request $request): array
    {
        $tz = config('cuidapp.zona_horaria');
        $hoy = CarbonImmutable::now($tz);

        $hasta = $this->fecha($request->query('hasta')) ?? $hoy->format('Y-m-d');
        $desde = $this->fecha($request->query('desde')) ?? CarbonImmutable::parse($hasta, $tz)->subDays(6)->format('Y-m-d');

        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        // Tope de 62 días para que el reporte no se vuelva lentísimo.
        $minimo = CarbonImmutable::parse($hasta, $tz)->subDays(61)->format('Y-m-d');

        return [max($desde, $minimo), $hasta];
    }

    private function fecha(mixed $valor): ?string
    {
        return is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) && strtotime($valor) ? $valor : null;
    }
}
