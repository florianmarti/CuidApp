<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use App\Models\Document;
use App\Models\User;
use App\Models\Notification;

class ProfileController extends Controller
{
    public function edit(Request $request)
{
    $user = $request->user();
    $documents = $user->documents()
                      ->orderBy('created_at', 'desc')
                      ->get()
                      ->pluck('verified', 'type')
                      ->all();
    $notifications = Notification::where('user_id', $user->id)
                                 ->where('read', false)
                                 ->orderBy('created_at', 'desc')
                                 ->get();
    \Log::info('Documentos de ' . $user->name . ': ' . json_encode($documents));
    \Log::info('Notificaciones de ' . $user->name . ': ' . json_encode($notifications->toArray()));

    return view('profile.edit', [
        'user' => $user,
        'documents' => $documents,
        'notifications' => $notifications,
    ]);
}

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }


    // public function updatePicture(Request $request)
    // {
    //     $request->validate([
    //         'profile_picture' => 'required|image|max:2048',
    //     ]);

    //     $user = Auth::user();
    //     if ($request->hasFile('profile_picture')) {
    //         if ($user->profile_picture) {
    //             Storage::delete('public/profiles/' . $user->profile_picture);
    //         }
    //         $path = $request->file('profile_picture')->store('profiles', 'public');
    //         $user->update(['profile_picture' => basename($path)]);
    //     }

    //     return redirect('/profile')->with('status', 'Foto de perfil actualizada.');
    // }

    public function uploadDocument(Request $request)
{
    $user = Auth::user();

    $request->validate([
        'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
        'type' => 'required|string',
    ]);

    $path = $request->file('document')->store('documents', 'public');
    $document = Document::create([
        'user_id' => $user->id,
        'file_path' => basename($path),
        'type' => $request->type,
        'verified' => false,
    ]);

    $admins = User::where('role', 'admin')->get();
    \Log::info("Admins encontrados: " . $admins->count());
    $message = $request->type === 'Selfie'
        ? "El usuario {$user->name} ha subido una selfie para aprobación. Documento ID: {$document->id}"
        : "El usuario {$user->name} ha subido un documento ({$request->type}) para verificación. Documento ID: {$document->id}";

    foreach ($admins as $admin) {
        \Log::info("Creando notificación para admin ID: {$admin->id}, mensaje: {$message}");
        Notification::create([
            'user_id' => $admin->id,
            'message' => $message,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $status = $request->type === 'Selfie'
        ? "Selfie subida y en espera de confirmación del administrador."
        : "Documento ({$request->type}) subido y en espera de verificación del administrador.";
    return redirect('/profile')->with('status', $status);
}
}
