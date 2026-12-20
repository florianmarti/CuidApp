<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Zona;
use App\Models\Contrato;
use App\Models\Document;
use App\Models\Notification;
use Illuminate\Http\Request;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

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
        $user = Auth::user();

        // La misma regla que en create(): antes solo se revisaba al mostrar el
        // formulario, así que un POST directo podía crear zonas de más.
        if ($user->role !== 'user') {
            return redirect('/dashboard')->with('error', 'Solo los usuarios pueden crear zonas.');
        }

        if ($user->zonas()->exists()) {
            return redirect('/dashboard')->with('error', 'Ya has creado una zona. Solo puedes tener una zona activa.');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        Zona::create([
            'name' => $request->name,
            'user_id' => $user->id,
        ]);

        return redirect('/dashboard')->with('status', 'Zona creada exitosamente.');
    }

    public function edit()
    {
        $zona = Auth::user()->zonas()->first();

        if (! $zona) {
            return redirect()->route('zonas.create')->with('error', 'Primero crea tu zona.');
        }

        return view('zonas.edit', ['zona' => $zona]);
    }

    public function update(Request $request)
    {
        $zona = Auth::user()->zonas()->first();

        if (! $zona) {
            return redirect()->route('zonas.create')->with('error', 'Primero crea tu zona.');
        }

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

        // Antes esto tronaba con error 500 si el usuario aún no tenía zona.
        if (! $zona) {
            return redirect()->route('zonas.create')->with('error', 'Primero crea tu zona para poder pedir un vigilador.');
        }

        $request->validate([
            'type' => ['required', 'in:24x24,Diurno,Nocturno'],
        ]);

        // Un predio puede tener hasta dos guardias (los que se relevan), pero
        // una sola solicitud en curso a la vez.
        if ($zona->contratos()->whereIn('status', ['pending', 'offered'])->exists()) {
            return redirect('/dashboard')->with('error', 'Tu zona ya tiene una solicitud pendiente.');
        }
        if ($zona->contratos()->where('status', 'active')->count() >= 2) {
            return redirect('/dashboard')->with('error', 'Tu zona ya tiene sus dos guardias asignados.');
        }

        $contrato = Contrato::create([
            'zona_id' => $zona->id,
            'vigilador_id' => null,
            'start_date' => null,
            'end_date' => null,
            'type' => $request->type,
            'status' => 'pending',
        ]);

        Notification::notifyAdmins(
            "El usuario {$user->name} ha solicitado un vigilador para la zona: {$zona->name} (Turno: {$request->type}).",
            ['contrato_id' => $contrato->id]
        );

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

    /**
     * Vigiladores a los que el admin puede ofrecer un contrato: rol vigilador,
     * no suspendidos ni dados de baja, con al menos un documento aprobado y
     * sin otro contrato activo.
     */
    private function eligibleVigiladores()
    {
        return User::where('role', 'vigilador')
            ->where('is_suspended', false)
            ->where(fn ($q) => $q->where('is_inactive', false)->orWhereNull('is_inactive'))
            ->whereHas('documents', fn ($q) => $q->where('verified', true))
            ->whereDoesntHave('contratos', fn ($q) => $q->where('status', 'active'))
            ->get();
    }

    public function assignVigilador(Contrato $contrato)
    {
        return view('admin.assign', ['contrato' => $contrato, 'vigiladores' => $this->eligibleVigiladores()]);
    }

    public function storeVigilador(Request $request, Contrato $contrato)
    {
        $request->validate([
            'vigilador_id' => 'required|integer|exists:users,id',
            'type' => 'required|string|in:24x24,Diurno,Nocturno',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
        ]);

        if (! in_array($contrato->status, ['pending', 'offered'], true)) {
            return redirect()->route('admin.contratos')->with('error', 'Este contrato ya no está esperando vigilador.');
        }

        $vigilador = User::findOrFail($request->input('vigilador_id'));

        if (! $vigilador->canReceiveOffers()) {
            return back()->withInput()->with('error', 'Ese usuario no puede recibir ofertas: debe ser vigilador, estar activo y tener al menos un documento aprobado.');
        }

        if ($vigilador->contratos()->where('status', 'active')->exists()) {
            return back()->withInput()->with('error', 'El vigilador seleccionado ya tiene un contrato activo.');
        }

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

    public function offer(Zona $zona)
    {
        $vigiladores = $this->eligibleVigiladores();

        return view('admin.offer', compact('zona', 'vigiladores'));
    }

    public function storeOffer(Request $request, Zona $zona)
    {
        $request->validate([
            'vigilador_id' => 'required|integer|exists:users,id',
            'type' => 'required|string|in:24x24,Diurno,Nocturno',
        ]);

        $vigilador = User::findOrFail($request->input('vigilador_id'));

        if (! $vigilador->canReceiveOffers()) {
            return redirect('/admin/dashboard')->with('error', 'Ese usuario no puede recibir ofertas: debe ser vigilador, estar activo y tener al menos un documento aprobado.');
        }

        if ($vigilador->contratos()->where('status', 'active')->exists()) {
            return redirect('/admin/dashboard')->with('error', 'El vigilador seleccionado ya tiene un contrato activo.');
        }

        $contrato = $zona->contratos()->whereIn('status', ['pending', 'offered'])->first();

        if ($contrato) {
            $contrato->update([
                'vigilador_id' => $vigilador->id,
                'type' => $request->input('type'),
                'status' => 'offered',
            ]);
        } else {
            $contrato = Contrato::create([
                'zona_id' => $zona->id,
                'vigilador_id' => $vigilador->id,
                'type' => $request->input('type'),
                'status' => 'offered',
            ]);
        }

        Notification::where('contrato_id', $contrato->id)->where('user_id', '!=', $vigilador->id)
            ->whereHas('user', fn ($q) => $q->where('role', 'vigilador'))
            ->delete();

        Notification::create([
            'user_id' => $vigilador->id,
            'contrato_id' => $contrato->id,
            'message' => "Te han ofrecido la zona: {$zona->name} (Turno: {$request->input('type')}). Acepta o rechaza en tu dashboard.",
            'read' => false,
        ]);

        return redirect('/admin/dashboard')->with('status', 'Oferta enviada al vigilador.');
    }

    /**
     * El vigilador acepta una oferta.
     *
     * Antes la ruta recibía un id y no revisaba de quién era el contrato: cualquier
     * usuario con sesión podía aceptar contratos ajenos cambiando el número en la
     * URL (eso se llama IDOR). Ahora Laravel busca el contrato por el {contrato} de
     * la ruta (route model binding) y la ContratoPolicy decide si este usuario puede
     * responderlo. Si no, Laravel corta con un 403.
     */
    public function acceptOffer(Contrato $contrato)
    {
        Gate::authorize('respond', $contrato);

        $vigilador = Auth::user();

        if ($vigilador->contratos()->where('status', 'active')->where('id', '!=', $contrato->id)->exists()) {
            return redirect('/dashboard')->with('error', 'Ya tienes un contrato activo. Termínalo antes de aceptar otro.');
        }

        // Quitamos el aviso de la oferta: ya se respondió.
        Notification::where('user_id', $vigilador->id)->where('contrato_id', $contrato->id)->delete();

        $contrato->update(['status' => 'active']);

        $rango = $contrato->start_date && $contrato->end_date
            ? ' desde '.$contrato->start_date->toDateString().' hasta '.$contrato->end_date->toDateString()
            : '';

        if ($contrato->zona && $contrato->zona->user_id) {
            Notification::create([
                'user_id' => $contrato->zona->user_id,
                'contrato_id' => $contrato->id,
                'message' => "El vigilador {$vigilador->name} aceptó cuidar tu zona {$contrato->zona->name} (Turno: {$contrato->type}){$rango}.",
                'read' => false,
            ]);
        }

        Notification::notifyAdmins(
            "El vigilador {$vigilador->name} aceptó la oferta para la zona: {$contrato->zona?->name} (Turno: {$contrato->type}){$rango}.",
            ['contrato_id' => $contrato->id]
        );

        return redirect('/dashboard')->with('status', 'Oferta aceptada exitosamente.');
    }

    /**
     * El vigilador rechaza una oferta.
     *
     * Antes se borraba el contrato y se creaba otro nuevo, con lo que se perdía el
     * historial. Ahora el mismo contrato vuelve a "pending" sin vigilador, y se
     * suma un rechazo al contador del vigilador (el admin lo usa para decidir
     * suspensiones).
     */
    public function rejectOffer(Contrato $contrato)
    {
        Gate::authorize('respond', $contrato);

        $vigilador = Auth::user();
        $zona = $contrato->zona;

        Notification::where('user_id', $vigilador->id)->where('contrato_id', $contrato->id)->delete();

        $contrato->update([
            'vigilador_id' => null,
            'start_date' => null,
            'end_date' => null,
            'status' => 'pending',
        ]);

        $vigilador->forceFill(['rejection_count' => (int) $vigilador->rejection_count + 1])->save();

        Notification::notifyAdmins(
            "El vigilador {$vigilador->name} rechazó la oferta para la zona: {$zona?->name} (Turno: {$contrato->type}). La solicitud volvió a pendientes.",
            ['contrato_id' => $contrato->id]
        );

        return redirect('/dashboard')->with('status', 'Oferta rechazada.');
    }

    /**
     * El vigilador marca que empieza o termina su turno.
     *
     * Es lo que el vigilador declara, no una verificación: los rondines con
     * hora, foto y ubicación llegan en la Fase 2.
     */
    public function toggleWorking(Request $request, Contrato $contrato)
    {
        Gate::authorize('toggleWorking', $contrato);

        // El switch ya no cambia nada: la entrada y el relevo se marcan en
        // Mi turno, con la ubicación, y el guardia no puede cerrar su turno.
        return redirect()->route('mi-turno')
            ->with('status', 'La entrada y el relevo se marcan aquí, en Mi turno, estando en el predio.');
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

            $user->forceFill([
                'profile_picture' => $selfie->file_path,
                'profile_picture_approved' => true,
            ])->save();

            Notification::create([
                'user_id' => $user->id,
                'message' => "Tu selfie ha sido aprobada y ahora es tu foto de perfil.",
                'read' => false,
            ]);
        }

        return redirect()->back()->with('success', 'Selfie aprobada.');
    }

    public function rejectProfilePicture(Request $request, $userId)
    {
        $user = User::findOrFail($userId);
        $selfie = $user->documents()->where('type', 'Selfie')
                                    ->where(function ($query) {
                                        $query->where('verified', false)->orWhereNull('verified');
                                    })->first();

        if ($selfie) {
            $selfie->deleteFile();
            $selfie->delete();

            Notification::create([
                'user_id' => $user->id,
                'message' => "Tu selfie fue rechazada. Sube una nueva con buena luz, bien enfocada y con fondo blanco.",
                'read' => false,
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

        $documentIds = $notifications->map(fn ($n) => self::documentIdFrom($n))->filter()->all();

        $documents = Document::whereIn('id', $documentIds)->get()->keyBy('id');

        return view('admin.dashboard', compact('zonas', 'notifications', 'documents'));
    }

    /**
     * Saca el id del documento de un aviso. Los avisos nuevos lo traen en
     * data['document_id']; los viejos solo en el texto ("Documento ID: 12").
     */
    public static function documentIdFrom(Notification $notification): ?int
    {
        if (! empty($notification->data['document_id'])) {
            return (int) $notification->data['document_id'];
        }

        if (preg_match('/Documento ID: (\d+)/', (string) $notification->message, $matches)) {
            return (int) $matches[1];
        }

        return null;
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
        'user_id' => $document->user_id,
        'message' => "Tu documento ({$document->type}) ha sido aprobado por el administrador.",
        'read' => false,
    ]);

    return redirect()->back()->with('status', 'Documento aprobado.');
}

    public function approvePhone($userId)
    {
        $user = User::findOrFail($userId);
        $user->forceFill(['phone_verified' => true])->save();

        Notification::create([
            'user_id' => $user->id,
            'message' => 'Tu número de teléfono '.PhoneNumber::display($user->phone_number).' ha sido verificado.',
            'read' => false,
        ]);

        return redirect()->route('admin.verify-documents')->with('status', 'Número de teléfono aprobado.');
    }
    public function deleteDocument(Request $request, $documentId)
    {
        // El motivo es opcional pero muy útil: el guardia sabe qué corregir
        // (por ejemplo "la constancia tiene más de 3 meses").
        $datos = $request->validate(['motivo' => ['nullable', 'string', 'max:200']]);

        $document = Document::findOrFail($documentId);
        $document->deleteFile();

        $mensaje = "Tu documento ({$document->type}) fue rechazado.";
        if (! empty($datos['motivo'])) {
            $mensaje .= ' Motivo: '.$datos['motivo'].'.';
        }
        $mensaje .= ' Sube uno nuevo desde tu perfil.';

        Notification::create([
            'user_id' => $document->user_id,
            'message' => $mensaje,
            'read' => false,
        ]);

        $document->delete();

        return redirect()->back()->with('status', 'Documento rechazado y guardia avisado.');
    }

    public function rejectPhone($userId)
    {
        $user = User::findOrFail($userId);
        $user->forceFill(['phone_number' => null, 'phone_verified' => false])->save();

        Notification::create([
            'user_id' => $user->id,
            'message' => "Tu número de teléfono fue rechazado. Por favor, contáctate con el administrador.",
            'read' => false,
        ]);

        return redirect()->route('admin.verify-documents')->with('status', 'Número de teléfono rechazado.');
    }

    public function addPhone(Request $request, $userId)
    {
        $user = User::findOrFail($userId);

        // Normalizamos antes de validar, para que "55 1234 5678" y "5512345678"
        // cuenten como el mismo número al revisar que no se repita.
        $request->merge(['phone_number' => PhoneNumber::normalize($request->phone_number) ?? $request->phone_number]);

        $request->validate([
            'phone_number' => ['required', 'regex:/^\+52\d{10}$/', Rule::unique('users', 'phone_number')->ignore($user->id)],
        ], [
            'phone_number.regex' => 'Escribe un teléfono de México de 10 dígitos.',
        ]);

        $user->forceFill([
            'phone_number' => $request->phone_number,
            'phone_verified' => true,
        ])->save();

        Notification::create([
            'user_id' => $user->id,
            'message' => 'Tu nuevo número de teléfono '.PhoneNumber::display($user->phone_number).' fue agregado y verificado por el administrador.',
            'read' => false,
        ]);

        return redirect()->route('admin.verify-documents')->with('status', 'Número de teléfono agregado y verificado.');
    }

    // Métodos relacionados con Vigiladores
    public function vigiladores()
    {
        // Activos primero, después suspendidos y al final los dados de baja.
        $vigiladores = User::where('role', 'vigilador')
            ->orderBy('is_inactive')->orderBy('is_suspended')->orderBy('name')
            ->get();

        $predios = Contrato::vigente()->whereIn('vigilador_id', $vigiladores->pluck('id'))
            ->with('zona')->get()->groupBy('vigilador_id');

        $conteo = $vigiladores->countBy(fn (User $v) => $v->estadoGuardia());

        return view('admin.vigiladores', compact('vigiladores', 'predios', 'conteo'));
    }

    public function inactivateVigilador($userId)
    {
        $user = User::findOrFail($userId);

        if ($user->is_inactive) {
            return redirect()->route('admin.vigiladores')->with('error', "El vigilador {$user->name} ya está inactivo.");
        }

        $updated = $user->forceFill([
            'is_inactive' => true,
            'is_suspended' => false,
        ])->save();

        if ($updated) {
            app(\App\Services\Turnos\ControlDeTurnos::class)->cerrarTurnosDe($user, Auth::user(), 'Guardia dado de baja.');
        }

        if (!$updated) {
            return redirect()->route('admin.vigiladores')->with('error', "Error al inactivar al vigilador {$user->name}.");
        }

        // Una baja definitiva termina sus contratos: el predio queda sin guardia y se ve así.
        $terminados = 0;
        Contrato::vigente()->where('vigilador_id', $user->id)->with('zona')->get()
            ->each(function (Contrato $contrato) use ($user, &$terminados) {
                $contrato->update(['status' => 'finished', 'end_date' => now(), 'is_working' => false]);
                $terminados++;

                if ($contrato->zona?->user_id && $contrato->zona->user_id !== Auth::id()) {
                    Notification::create([
                        'user_id' => $contrato->zona->user_id,
                        'contrato_id' => $contrato->id,
                        'message' => "{$user->name} ya no cuida {$contrato->zona->name}. El administrador asignará a otro guardia.",
                        'read' => false,
                    ]);
                }
            });

        // Las ofertas que tenía sin contestar vuelven a quedar libres para asignarlas a otro.
        Contrato::where('vigilador_id', $user->id)->where('status', 'offered')
            ->update(['status' => 'pending', 'vigilador_id' => null]);

        Notification::create([
            'user_id' => $user->id,
            'message' => "Tu cuenta ha sido inactivada permanentemente debido a múltiples rechazos o incumplimiento de reglas. Contacta al administrador para más información.",
            'read' => false,
        ]);

        $extra = $terminados > 0 ? " Se terminó su contrato en {$terminados} predio(s); asigna otro guardia desde Contratos." : '';

        return redirect()->route('admin.vigiladores')->with('status', "{$user->name} quedó dado de baja.{$extra}");
    }

    public function toggleVigiladorStatus(Request $request, $userId)
    {
        $user = User::findOrFail($userId);

        if ($user->is_inactive) {
            return redirect()->route('admin.vigiladores')->with('error', "No puedes modificar el estado de un vigilador inactivo.");
        }

        $newStatus = !$user->is_suspended;
        $updated = $user->forceFill(['is_suspended' => $newStatus])->save();

        if (!$updated) {
            return redirect()->route('admin.vigiladores')->with('error', 'Error al actualizar el estado del vigilador.');
        }

        // Suspendido no puede estar "en turno": su contrato sigue, pero sin trabajar.
        if ($newStatus) {
            app(\App\Services\Turnos\ControlDeTurnos::class)->cerrarTurnosDe($user, $request->user(), 'Guardia suspendido.');
            Contrato::where('vigilador_id', $user->id)->where('is_working', true)->update(['is_working' => false]);
        }

        if ($newStatus) {
            Notification::create([
                'user_id' => $user->id,
                'message' => "Tu cuenta ha sido suspendida temporalmente. En breve solucionaremos este inconveniente.",
                'read' => false,
            ]);
            $message = "{$user->name} quedó suspendido: no puede registrar rondines hasta que lo reactives.";
        } else {
            Notification::create([
                'user_id' => $user->id,
                'message' => "Tu cuenta ha sido reactivada por el administrador. Ya puedes continuar usando Cuidapp.",
                'read' => false,
            ]);
            $message = "{$user->name} está activo otra vez.";
        }

        return redirect()->route('admin.vigiladores')->with('status', $message);
    }
}
