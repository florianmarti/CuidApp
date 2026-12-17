<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    public function markAsRead(Notification $notification)
    {
        Gate::authorize('update', $notification);

        $notification->update(['read' => true]);

        return redirect()->back()->with('status', 'Notificación marcada como leída.');
    }

    // Estas dos rutas ya existían en routes/web.php pero sus métodos no,
    // así que los botones daban error 500.
    public function markAllAsRead(Request $request)
    {
        Notification::where('user_id', $request->user()->id)
            ->where('read', false)
            ->update(['read' => true]);

        return redirect()->back()->with('status', 'Todas las notificaciones quedaron como leídas.');
    }

    public function deleteAll(Request $request)
    {
        Notification::where('user_id', $request->user()->id)->delete();

        return redirect()->back()->with('status', 'Notificaciones eliminadas.');
    }
}
