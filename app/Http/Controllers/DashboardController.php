<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Document;
use App\Models\Incidente;
use App\Models\Rondin;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $zona = $user->role === 'user' ? $user->zonas()->first() : null;
        // Antes se buscaba por notifiable_id, que nunca se guardaba: el
        // dashboard siempre salía sin avisos. Ahora se busca por user_id.
        $notifications = \App\Models\Notification::where('user_id', $user->id)
                                                 ->where('read', false)
                                                 ->latest()
                                                 ->get();
        $offers = $user->role === 'vigilador' ? Contrato::where('vigilador_id', $user->id)->where('status', 'offered')->get() : collect();
        $activeContracts = $user->role === 'vigilador' ? Contrato::where('vigilador_id', $user->id)->where('status', 'active')->get() : collect();
        $pendingContractsCount = $user->role === 'admin' ? Contrato::where('status', 'pending')->count() : 0;

        $userContracts = $user->role === 'user' ? Contrato::whereHas('zona', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->with('zona', 'vigilador')->get() : collect();

        // Resumen para el admin: lo que conviene mirar al entrar.
        $resumen = null;
        if ($user->role === 'admin') {
            $semana = now()->subDays(7);
            $resumen = [
                'predios' => Zona::count(),
                'guardias' => User::guardiasActivos()->count(),
                'guardias_fuera' => User::where('role', 'vigilador')
                    ->where(fn ($q) => $q->where('is_suspended', true)->orWhere('is_inactive', true))
                    ->count(),
                'rondines' => Rondin::where('registrado_en', '>=', $semana)->count(),
                'incidentes' => Incidente::where('registrado_en', '>=', $semana)->count(),
                'documentos' => Document::whereNull('verified')->orWhere('verified', false)->count(),
            ];
        }

        return view('dashboard', [
            'resumen' => $resumen,
            'user' => $user,
            'zona' => $zona,
            'notifications' => $notifications,
            'offers' => $offers,
            'activeContracts' => $activeContracts,
            'userContracts' => $userContracts,
            'role' => $user->role,
            'pendingContractsCount' => $pendingContractsCount,
        ])->with('status', session('status'));
    }
}
