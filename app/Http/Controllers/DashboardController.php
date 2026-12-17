<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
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

        return view('dashboard', [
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
