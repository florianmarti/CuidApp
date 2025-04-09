<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Zona;
use App\Models\Contrato;
use App\Models\Document;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Redirect;

class ZonaController extends Controller
{
    // Métodos relacionados con Zonas
    public function create()
    {
        $user = Auth::user();

        if ($user->role !== 'user') {
            return redirect('/dashboard')->with('error', 'Solo los usuarios pueden crear zonas.');
        }

        if ($user->zonas()->exists()) {
            return redirect('/dashboard')->with('error', 'Ya has creado una zona. Solo puedes tener una zona activa.');
        }

        return view('zonas.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        Zona::create([
            'name' => $request->name,
            'user_id' => Auth::user()->id,
        ]);

        return redirect('/dashboard')->with('status', 'Zona creada exitosamente.');
    }

    public function edit()
    {
        $zona = Auth::user()->zonas()->first();

        return view('zonas.edit', ['zona' => $zona]);
    }

    public function update(Request $request)
    {
        $zona = Auth::user()->zonas()->first();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $zona->update([
            'name' => $request->name,
        ]);

        return redirect('/dashboard')->with('status', 'Zona actualizada exitosamente.');
    }

    // Métodos relacionados con Contratos
    public function contract()
    {
        return view('zonas.contract');
    }

    public function storeContract(Request $request)
    {
        $user = Auth::user();
        $zona = $user->zonas()->first();

        $request->validate([
            'type' => ['required', 'in:Diurno,Nocturno'],
        ]);

        if ($zona->contratos()->whereIn('status', ['pending', 'active'])->exists()) {
            return redirect('/dashboard')->with('error', 'Tu zona ya tiene una solicitud pendiente o un vigilador activo asignado.');
        }

        $contrato = Contrato::create([
            'zona_id' => $zona->id,
            'vigilador_id' => null,
            'start_date' => null,
            'end_date' => null,
            'type' => $request->type,
            'status' => 'pending',
        ]);

        // Notificar a todos los administradores
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'contrato_id' => $contrato->id,
                'message' => "El usuario {$user->name} ha solicitado un vigilador para la zona: {$zona->name} (Turno: {$request->type}).",
                'read' => false,
            ]);
        }

        return redirect('/dashboard')->with('status', 'Solicitud enviada al administrador.');
    }

    public function adminContratos(Request $request)
    {
        $contratos = Contrato::with('zona', 'vigilador')->get()->groupBy('status');

        return view('admin.contratos', [
            'contratosPendientes' => $contratos['pending'] ?? collect(),
            'contratosOfertados' => $contratos['offered'] ?? collect(),
            'contratosActivos' => $contratos['active'] ?? collect(),
            'contratosFinalizados' => $contratos['finished'] ?? collect(),
            'contratosRechazados' => $contratos['rejected'] ?? collect(),
        ]);
    }

    public function assignVigilador($contrato)
    {
        $contrato = Contrato::findOrFail($contrato);
        $vigiladores = User::where('role', 'vigilador')
            ->whereDoesntHave('contratos', function ($query) {
                $query->where('status', 'active');
            })->get();

        return view('admin.assign', ['contrato' => $contrato, 'vigiladores' => $vigiladores]);
    }

    public function storeVigilador(Request $request, $contratoId)
    {
        $request->validate([
            'vigilador_id' => 'required|exists:users,id',
            'type' => 'required|string|in:Diurno,Nocturno',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
        ]);

        $contrato = Contrato::findOrFail($contratoId);
        $vigilador = User::findOrFail($request->input('vigilador_id'));

        $contrato->update([
            'vigilador_id' => $vigilador->id,
            'type' => $request->input('type'),
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'status' => 'offered',
        ]);

        Notification::create([
            'user_id' => $vigilador->id,
            'contrato_id' => $contrato->id,
            'message' => "Te han ofrecido la zona: {$contrato->zona->name} (Turno: {$contrato->type}) desde {$contrato->start_date->toDateString()} hasta {$contrato->end_date->toDateString()}. Acepta o rechaza en tu dashboard.",
            'read' => false,
        ]);

        return redirect('/dashboard')->with('status', 'Oferta enviada al vigilador.');
    }

    public function offer($zona)
    {
        $zona = Zona::findOrFail($zona);
        $vigiladores = User::where('role', 'vigilador')
            ->whereDoesntHave('contratos', function ($query) {
                $query->where('status', 'active');
            })->get();

        return view('admin.offer', compact('zona', 'vigiladores'));
    }

    public function storeOffer(Request $request, $zonaId)
    {
        Log::info("Iniciando storeOffer para zona_id: {$zonaId}", $request->all());

        $zona = Zona::findOrFail($zonaId);
        $vigilador = User::findOrFail($request->input('vigilador_id'));

        if ($vigilador->contratos()->where('status', 'active')->exists()) {
            Log::info("Vigilador {$vigilador->id} ya tiene un contrato activo.");
            return redirect('/admin/dashboard')->with('error', 'El vigilador seleccionado ya tiene un contrato activo.');
        }

        $contrato = $zona->contratos()->whereIn('status', ['pending', 'offered'])->first();

        if ($contrato) {
            $contrato->update([
                'vigilador_id' => $vigilador->id,
                'type' => $request->input('type'),
                'status' => 'offered',
            ]);
            Log::info("Contrato actualizado: id {$contrato->id}, status 'offered', vigilador_id {$vigilador->id}");
        } else {
            $contrato = Contrato::create([
                'zona_id' => $zona->id,
                'vigilador_id' => $vigilador->id,
                'type' => $request->input('type'),
                'status' => 'offered',
            ]);
            Log::info("Contrato creado: id {$contrato->id}, status 'offered', vigilador_id {$vigilador->id}");
        }

        Notification::where('user_id', $vigilador->id)
            ->where('contrato_id', $contrato->id)
            ->delete();

        Notification::create([
            'user_id' => $vigilador->id,
            'contrato_id' => $contrato->id,
            'message' => "Te han ofrecido la zona: {$zona->name} (Turno: {$request->input('type')}). Acepta o rechaza en tu dashboard.",
            'read' => false,
        ]);
        Log::info("Notificación creada para vigilador {$vigilador->id}");

        return redirect('/admin/dashboard')->with('status', 'Oferta enviada al vigilador.');
    }

    public function acceptOffer($contratoId)
    {
        $contrato = Contrato::findOrFail($contratoId);

        if (!Auth::check()) {
            return redirect('/login')->with('error', 'Debes estar autenticado para aceptar una oferta.');
        }

        Notification::where('user_id', Auth::id())->where('contrato_id', $contrato->id)->delete();
        Notification::where('user_id', Auth::id())
            ->where('message', "Te han ofrecido la zona: {$contrato->zona->name} (Turno: {$contrato->type}) desde {$contrato->start_date} hasta {$contrato->end_date}. Acepta o rechaza en tu dashboard.")
            ->delete();

        $contrato->update(['status' => 'active']);

        if ($contrato->zona && $contrato->zona->user) {
            Notification::create([
                'user_id' => $contrato->zona->user->id,
                'contrato_id' => $contrato->id,
                'message' => "El vigilador " . Auth::user()->name . " ha aceptado tu solicitud para la zona: {$contrato->zona->name} (Turno: {$contrato->type}) desde " . $contrato->start_date->toDateString() . " hasta " . $contrato->end_date->toDateString() . ".",
                'read' => false,
            ]);
        }

        $admin = User::where('role', 'admin')->first();
        if ($admin) {
            Notification::create([
                'user_id' => $admin->id,
                'contrato_id' => $contrato->id,
                'message' => "El vigilador " . Auth::user()->name . " ha aceptado la oferta para la zona: {$contrato->zona->name} (Turno: {$contrato->type}) desde " . $contrato->start_date->toDateString() . " hasta " . $contrato->end_date->toDateString() . ".",
                'read' => false,
            ]);
        }

        return redirect('/dashboard')->with('status', 'Oferta aceptada exitosamente.');
    }

    public function rejectOffer($contratoId)
    {
        $contrato = Contrato::findOrFail($contratoId);
        $zona = $contrato->zona;

        Notification::where('user_id', Auth::id())->where('contrato_id', $contrato->id)->delete();
        Notification::where('user_id', Auth::id())
            ->where('message', "Te han ofrecido la zona: {$zona->name} (Turno: {$contrato->type}) desde {$contrato->start_date} hasta {$contrato->end_date}. Acepta o rechaza en tu dashboard.")
            ->delete();

        $contrato->delete();

        $newContrato = Contrato::create([
            'zona_id' => $zona->id,
            'user_id' => $zona->user_id,
            'type' => $contrato->type,
            'status' => 'pending',
        ]);

        Notification::create([
            'user_id' => User::where('role', 'admin')->first()->id,
            'contrato_id' => $newContrato->id,
            'message' => "El vigilador " . Auth::user()->name . " ha rechazado la oferta para la zona: {$zona->name} (Turno: {$contrato->type}).",
            'read' => false,
        ]);

        return redirect('/dashboard')->with('status', 'Oferta rechazada exitosamente.');
    }

    public function toggleWorking(Request $request, Contrato $contrato)
{
    $vigilador = $contrato->vigilador;
    $contrato->is_working = !$contrato->is_working;
    $contrato->save();

    $message = $contrato->is_working
        ? "El vigilador {$vigilador->name} está activo en la zona {$contrato->zona->address}."
        : "El vigilador {$vigilador->name} está inactivo en la zona {$contrato->zona->address}.";

    Notification::create([
        'notifiable_id' => $contrato->zona->user_id,
        'notifiable_type' => User::class,
        'message' => $message,
        'read' => false,
    ]);

    return redirect()->back()->with('status', 'Estado actualizado.');
}

    // Métodos relacionados con Selfies y Fotos de Perfil
    public function manageProfilePictures(Request $request)
{
    $search = $request->input('search');
    $users = User::whereHas('documents', function ($query) {
        $query->where('type', 'Selfie')
              ->where(function ($q) {
                  $q->where('verified', false)
                    ->orWhereNull('verified');
              });
    })->when($search, function ($query, $search) {
        return $query->where('name', 'like', "%{$search}%");
    })->get();

    return view('admin.manage-profile-pictures', compact('users'));
}

    public function updateProfilePicture(Request $request, $userId)
    {
        $user = User::findOrFail($userId);
        $selfie = $user->documents()->where('type', 'Selfie')
                                    ->where(function ($query) {
                                        $query->where('verified', false)->orWhereNull('verified');
                                    })->first();

        if ($selfie) {
            $selfie->verified = true;
            $selfie->save();

            $user->profile_picture = $selfie->file_path;
            $user->profile_picture_approved = true;
            $user->save();

            \Log::info("Creando notificación de aprobación para user_id: {$user->id}");
            Notification::create([
                'user_id' => $user->id,
                'message' => "Tu selfie ha sido aprobada y ahora es tu foto de perfil.",
                'read' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->back()->with('success', 'Selfie aprobada.');
    }

    public function rejectProfilePicture(Request $request, $userId)
    {
        \Log::info("Llamando a rejectProfilePicture para user_id: {$userId}");
        $user = User::findOrFail($userId);
        $selfie = $user->documents()->where('type', 'Selfie')
                                    ->where(function ($query) {
                                        $query->where('verified', false)->orWhereNull('verified');
                                    })->first();

        if ($selfie) {
            Storage::disk('public')->delete('documents/' . $selfie->file_path);
            $selfie->delete();

            \Log::info("Creando notificación de rechazo para user_id: {$user->id}");
            Notification::create([
                'user_id' => $user->id,
                'message' => "Tu selfie ha sido rechazada. Por favor, sube una nueva con mejor iluminación, enfoque claro y fondo blanco.",
                'read' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->back()->with('status', 'Selfie rechazada.');
    }

    // Métodos relacionados con Administración
    public function adminDashboard()
    {
        $zonas = Zona::whereDoesntHave('contratos', function ($query) {
            $query->whereIn('status', ['pending', 'offered', 'active']);
        })->with('user')->get();

        $notifications = Notification::where('user_id', Auth::id())
                                    ->where('read', 0)
                                    ->get();

        $documentIds = $notifications->map(function ($notification) {
            if (preg_match('/Documento ID: (\d+)/', $notification->message, $matches)) {
                return (int)$matches[1];
            }
            return null;
        })->filter()->all();

        $documents = Document::whereIn('id', $documentIds)->get()->keyBy('id');

        return view('admin.dashboard', compact('zonas', 'notifications', 'documents'));
    }

    public function verifyDocuments(Request $request)
{
    $search = $request->query('search');
    $documents = Document::where(function ($query) {
        $query->where('verified', 0)
              ->orWhere('verified', false)
              ->orWhereNull('verified');
    })
    ->when($search, function ($query, $search) {
        $query->whereHas('user', function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%");
        });
    })
    ->with('user')
    ->get();

    \Log::info("Documentos pendientes encontrados: " . $documents->count());
    \Log::info("Detalles de documentos: " . $documents->toJson());

    $usersWithPendingPhone = User::where('phone_verified', 0)
                                 ->whereNotNull('phone_number')
                                 ->when($search, function ($query, $search) {
                                     $query->where('name', 'like', "%{$search}%");
                                 })
                                 ->get();

    return view('admin.verify-documents', compact('documents', 'usersWithPendingPhone'));
}

public function approveDocument($documentId)
{
    $document = Document::findOrFail($documentId);
    $document->verified = true;
    $document->save();

    Notification::create([
        'user_id' => $document->user_id, // Añadido
        'message' => "Tu documento ({$document->type}) ha sido aprobado por el administrador.",
        'read' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return redirect()->back()->with('status', 'Documento aprobado.');
}

    public function approvePhone($userId)
    {
        $user = User::findOrFail($userId);
        $user->update(['phone_verified' => true]);

        Notification::create([
            'user_id' => $user->id,
            'message' => "Tu número de teléfono {$user->phone_number} ha sido verificado.",
            'read' => false,
        ]);

        return redirect()->route('admin.verify-documents')->with('status', 'Número de teléfono aprobado.');
    }
    public function deleteDocument($documentId)
{
    $document = Document::findOrFail($documentId);
    Storage::disk('public')->delete('documents/' . $document->file_path);

    Notification::create([
        'user_id' => $document->user_id, // Añadido
        'message' => "Tu documento ({$document->type}) ha sido rechazado. Por favor, sube uno nuevo.",
        'read' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $document->delete(); // Movido después de la notificación para asegurar que $document esté disponible

    return redirect()->back()->with('status', 'Documento eliminado.');
}

    public function rejectPhone($userId)
    {
        $user = User::findOrFail($userId);
        $user->update(['phone_number' => null, 'phone_verified' => false]);

        Notification::create([
            'user_id' => $user->id,
            'message' => "Tu número de teléfono fue rechazado. Por favor, contáctate con el administrador.",
            'read' => false,
        ]);

        return redirect()->route('admin.verify-documents')->with('status', 'Número de teléfono rechazado.');
    }

    public function addPhone(Request $request, $userId)
    {
        $request->validate([
            'phone_number' => ['required', 'string', 'max:255', 'regex:/^\d{10}$/', 'unique:users'],
        ]);

        $user = User::findOrFail($userId);
        $user->update([
            'phone_number' => $request->phone_number,
            'phone_verified' => true,
        ]);

        Notification::create([
            'user_id' => $user->id,
            'message' => "Tu nuevo número de teléfono {$user->phone_number} ha sido agregado y verificado por el administrador.",
            'read' => false,
        ]);

        return redirect()->route('admin.verify-documents')->with('status', 'Número de teléfono agregado y verificado.');
    }

    // Métodos relacionados con Vigiladores
    public function vigiladores()
    {
        $vigiladores = User::where('role', 'vigilador')->get();

        return view('admin.vigiladores', compact('vigiladores'));
    }

    public function inactivateVigilador($userId)
    {
        $user = User::findOrFail($userId);

        Log::info("Inactivando vigilador: {$user->name}, is_inactive actual: {$user->is_inactive}");

        if ($user->is_inactive) {
            return redirect()->route('admin.vigiladores')->with('error', "El vigilador {$user->name} ya está inactivo.");
        }

        $updated = $user->update([
            'is_inactive' => true,
            'is_suspended' => false,
        ]);

        if (!$updated) {
            return redirect()->route('admin.vigiladores')->with('error', "Error al inactivar al vigilador {$user->name}.");
        }

        Notification::create([
            'user_id' => $user->id,
            'message' => "Tu cuenta ha sido inactivada permanentemente debido a múltiples rechazos o incumplimiento de reglas. Contacta al administrador para más información.",
            'read' => false,
        ]);

        return redirect()->route('admin.vigiladores')->with('status', "Vigilador {$user->name} ha sido inactivado permanentemente.");
    }

    public function toggleVigiladorStatus(Request $request, $userId)
    {
        $user = User::findOrFail($userId);

        if ($user->is_inactive) {
            return redirect()->route('admin.vigiladores')->with('error', "No puedes modificar el estado de un vigilador inactivo.");
        }

        $newStatus = !$user->is_suspended;
        $updated = $user->update(['is_suspended' => $newStatus]);

        if (!$updated) {
            return redirect()->route('admin.vigiladores')->with('error', 'Error al actualizar el estado del vigilador.');
        }

        if ($newStatus) {
            Notification::create([
                'user_id' => $user->id,
                'message' => "Tu cuenta ha sido suspendida temporalmente. En breve solucionaremos este inconveniente.",
                'read' => false,
            ]);
            $message = "Vigilador {$user->name} ha sido suspendido.";
        } else {
            Notification::create([
                'user_id' => $user->id,
                'message' => "Tu cuenta ha sido reactivada por el administrador. Ya puedes continuar usando Cuidapp.",
                'read' => false,
            ]);
            $message = "Vigilador {$user->name} ha sido reactivado.";
        }

        return redirect()->route('admin.vigiladores')->with('status', $message);
    }
}
