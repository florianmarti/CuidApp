<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use App\Models\Document;
use App\Models\Notification;
use Illuminate\Validation\Rule;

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
            // Antes aceptaba cualquier texto; ahora solo los tipos que conocemos.
            'type' => ['required', 'string', Rule::in(Document::TYPES)],
        ]);

        if ($request->type === 'Antecedentes penales' && $user->role !== 'vigilador') {
            return back()->withErrors(['type' => 'Ese documento solo lo suben los vigiladores.']);
        }

        // Disco privado: el archivo NO queda accesible por una URL pública.
        $path = $request->file('document')->store(Document::DIRECTORY, Document::DISK);

        $document = Document::create([
            'user_id' => $user->id,
            'file_path' => basename($path),
            'type' => $request->type,
            'verified' => false,
        ]);

        $message = $request->type === 'Selfie'
            ? "El usuario {$user->name} subió una selfie para aprobación."
            : "El usuario {$user->name} subió un documento ({$request->type}) para verificación.";

        Notification::notifyAdmins($message, ['data' => ['document_id' => $document->id]]);

        $status = $request->type === 'Selfie'
            ? 'Selfie subida y en espera de confirmación del administrador.'
            : "Documento ({$request->type}) subido y en espera de verificación del administrador.";

        return redirect('/profile')->with('status', $status);
    }

    /**
     * Foto de perfil del usuario con sesión (su selfie aprobada).
     */
    public function photo(Request $request)
    {
        $user = $request->user();

        $selfie = $user->profile_picture && $user->profile_picture_approved
            ? $user->documents()->where('file_path', $user->profile_picture)->first()
            : null;

        if (! $selfie) {
            return redirect(asset('images/avatar-placeholder.svg'));
        }

        return redirect()->route('documents.show', $selfie);
    }
}
