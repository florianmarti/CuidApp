<?php

namespace App\Http\Controllers;

use App\Contracts\PasarelaPagos;
use App\Exceptions\PagosEnLineaNoConfigurados;
use App\Models\Cargo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * "Mi cuenta": lo que ve el vecino sobre los pagos de su casa.
 */
class EstadoCuentaController extends Controller
{
    public function index(Request $request)
    {
        $casas = $request->user()->casas()
            ->with([
                'zona',
                'cargos' => fn ($q) => $q->with(['plan', 'pagos'])->orderByDesc('periodo')->limit(12),
            ])
            ->get();

        return view('cuenta.index', compact('casas'));
    }

    public function pagar(Cargo $cargo, PasarelaPagos $pasarela)
    {
        Gate::authorize('pagar', $cargo);

        try {
            return redirect()->away($pasarela->urlDePago($cargo));
        } catch (PagosEnLineaNoConfigurados) {
            return back()->with('error', 'Los pagos en línea todavía no están activos. Por ahora paga en efectivo o por transferencia con tu comité.');
        } catch (Throwable $e) {
            Log::error('No se pudo crear la sesión de pago.', ['cargo_id' => $cargo->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'No pudimos abrir la página de pago. Intenta de nuevo en unos minutos.');
        }
    }

    /**
     * A donde vuelve el vecino desde Stripe. OJO: no marca nada como pagado.
     * Solo el aviso firmado de Stripe (webhook) registra el pago.
     */
    public function pagoEnviado(Cargo $cargo)
    {
        Gate::authorize('view', $cargo);

        return redirect()->route('cuenta.index')->with('success', 'Recibimos tu solicitud de pago. Si pagaste con tarjeta, se verá en unos minutos. Si elegiste SPEI, se confirma cuando llegue tu transferencia a la CLABE que te dio Stripe.');
    }
}
