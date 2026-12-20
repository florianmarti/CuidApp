<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ZonaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\MiTurnoController;
use App\Http\Controllers\ReportePublicoController;
use App\Http\Controllers\SolicitudDemoController;
use App\Http\Controllers\Admin\PuntoControlController;
use App\Http\Controllers\Admin\ReporteController;
use App\Http\Controllers\Admin\ClientesController;
use App\Http\Controllers\Admin\ContratosServicioController;
use App\Http\Controllers\Admin\GuardiasAsignadosController;
use App\Http\Controllers\Admin\TurnosController;
use App\Http\Controllers\TurnoController;
use Illuminate\Support\Facades\Route;

// Rutas públicas
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Aviso de privacidad y términos: solo existen con los datos legales en el .env.
Route::get('/aviso-de-privacidad', function () {
    abort_unless(\App\Support\Legal::listo(), 404);
    return view('legal.privacidad', ['legal' => config('cuidapp.legal')]);
})->name('legal.privacidad');

Route::get('/terminos', function () {
    abort_unless(\App\Support\Legal::listo(), 404);
    return view('legal.terminos', ['legal' => config('cuidapp.legal')]);
})->name('legal.terminos');

// Solicitud de demo desde la portada: 5 por minuto por IP contra spam.
Route::post('/solicitar-demo', [SolicitudDemoController::class, 'store'])
    ->middleware('throttle:5,1')->name('demo.store');

Route::get('/about', function () {
    return view('about');
})->name('about');

Route::get('/resources', function () {
    return view('resources');
})->name('resources');
// Rutas relacionadas con el Dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'EnsureEmailIsConfirmed'])
    ->name('dashboard');

// Rutas de confirmación de email
Route::get('/confirm-email/{token}', [App\Http\Controllers\Auth\EmailConfirmationController::class, 'confirm'])
    ->name('email.confirm');
Route::middleware('guest')->group(function () {
    Route::get('/confirmacion/reenviar', [App\Http\Controllers\Auth\ReenviarConfirmacionController::class, 'create'])
        ->name('confirmacion.reenviar');
    Route::post('/confirmacion/reenviar', [App\Http\Controllers\Auth\ReenviarConfirmacionController::class, 'store'])
        ->middleware('throttle:3,10')->name('confirmacion.reenviar.store');
});

// Rutas para usuarios autenticados (Breeze + Cuidapp)
Route::middleware(['auth', 'EnsureEmailIsConfirmed', 'not.inactive'])->group(function () {
    // Perfil de Breeze adaptado
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Funcionalidades de Cuidapp
    // Route::post('/profile/picture', [ProfileController::class, 'updatePicture'])->name('profile.picture');
    Route::post('/profile/document', [ProfileController::class, 'uploadDocument'])->name('profile.document');
    Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');

    // Documentos privados: solo los ve su dueño o un admin (DocumentPolicy).
    Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');

    // Gestión de zonas (usuarios)
    Route::get('/zonas/create', [ZonaController::class, 'create'])->name('zonas.create');
    Route::post('/zonas', [ZonaController::class, 'store'])->name('zonas.store');
    Route::get('/zonas/edit', [ZonaController::class, 'edit'])->name('zonas.edit');
    Route::patch('/zonas', [ZonaController::class, 'update'])->name('zonas.update');

    // Solicitud de contratos (usuarios)
    Route::get('/zonas/contract', [ZonaController::class, 'contract'])->name('zonas.contract');
    Route::post('/zonas/contract', [ZonaController::class, 'storeContract'])->name('zonas.contract.store');

    // Acciones de vigiladores (aceptar/rechazar ofertas)
    Route::post('/vigilador/accept/{contrato}', [ZonaController::class, 'acceptOffer'])->name('vigilador.accept');
    Route::post('/vigilador/reject/{contrato}', [ZonaController::class, 'rejectOffer'])->name('vigilador.reject');

    // Toggle de trabajo del vigilador
    Route::post('/vigilador/toggle-working/{contrato}', [ZonaController::class, 'toggleWorking'])->name('vigilador.toggle-working');

    // Marcado de notificaciones como leídas
    Route::patch('/notifications/read/{notification}', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    // Eliminar en grupo las notificaciones
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');
    Route::post('/notifications/delete-all', [NotificationController::class, 'deleteAll'])->name('notifications.deleteAll');

    // Fase 2: rondines del vigilador. Los POST llevan freno (throttle) contra
    // dobles envíos: 10 por minuto por guardia.
    Route::get('/mi-turno', [MiTurnoController::class, 'index'])->name('mi-turno');
    Route::post('/mi-turno/puntos/{punto}/rondines', [MiTurnoController::class, 'storeRondin'])
        ->middleware('throttle:rondines')->name('mi-turno.rondines.store');
    Route::post('/mi-turno/incidentes', [MiTurnoController::class, 'storeIncidente'])
        ->middleware('throttle:rondines')->name('mi-turno.incidentes.store');

    // Turno y relevo: entrada (o llegada para el relevo) y entrega del turno.
    Route::post('/mi-turno/contratos/{contrato}/llegada', [TurnoController::class, 'llegada'])
        ->middleware('throttle:rondines')->name('mi-turno.llegada');
    Route::post('/mi-turno/entregar', [TurnoController::class, 'entregar'])
        ->middleware('throttle:rondines')->name('mi-turno.entregar');
    Route::post('/mi-turno/aceptar', [TurnoController::class, 'aceptar'])
        ->middleware('throttle:rondines')->name('mi-turno.aceptar');
    Route::post('/mi-turno/rechazar', [TurnoController::class, 'rechazar'])
        ->middleware('throttle:rondines')->name('mi-turno.rechazar');
    Route::post('/mi-turno/sin-reporte', [TurnoController::class, 'sinReporte'])
        ->middleware('throttle:rondines')->name('mi-turno.sin-reporte');
    Route::get('/relevos/{relevo}/foto', [TurnoController::class, 'foto'])->name('relevos.foto');
});

// Rutas para administradores (requiere rol 'admin')
Route::middleware(['auth', 'EnsureEmailIsConfirmed', 'admin'])->group(function () {
    Route::get('/admin/dashboard', [ZonaController::class, 'adminDashboard'])->name('admin.dashboard');
    // Guardias asignados (en la base, "contratos": guardia + predio + turno + fechas).
    Route::get('/admin/contratos', [GuardiasAsignadosController::class, 'index'])->name('admin.contratos');
    Route::get('/admin/contratos/asignar', [GuardiasAsignadosController::class, 'create'])->name('admin.contratos.create');
    Route::post('/admin/contratos/asignar', [GuardiasAsignadosController::class, 'store'])->name('admin.contratos.crear');
    Route::get('/admin/contratos/{contrato}/editar', [GuardiasAsignadosController::class, 'edit'])->whereNumber('contrato')->name('admin.contratos.edit');
    Route::patch('/admin/contratos/{contrato}', [GuardiasAsignadosController::class, 'update'])->whereNumber('contrato')->name('admin.contratos.update');
    Route::post('/admin/contratos/{contrato}/terminar', [GuardiasAsignadosController::class, 'terminar'])->whereNumber('contrato')->name('admin.contratos.terminar');
    Route::delete('/admin/contratos/{contrato}', [GuardiasAsignadosController::class, 'destroy'])->whereNumber('contrato')->name('admin.contratos.destroy');
    Route::get('/admin/contratos/{contrato}/assign', [ZonaController::class, 'assignVigilador'])->whereNumber('contrato')->name('admin.contratos.assign');
    Route::post('/admin/contratos/{contrato}', [ZonaController::class, 'storeVigilador'])->whereNumber('contrato')->name('admin.contratos.store');
    Route::get('/admin/offer/{zona}', [ZonaController::class, 'offer'])->name('admin.offer');
    Route::post('/admin/offer/{zona}', [ZonaController::class, 'storeOffer'])->name('admin.offer.store');
    Route::get('/admin/vigiladores', [ZonaController::class, 'vigiladores'])->name('admin.vigiladores');
    Route::post('/admin/vigilador/{user}/toggle', [ZonaController::class, 'toggleVigiladorStatus'])->name('admin.vigilador.toggle');
    Route::post('/admin/vigilador/{user}/inactivate', [ZonaController::class, 'inactivateVigilador'])->name('admin.vigilador.inactivate'); // Añadida
    Route::get('/admin/verify-documents', [ZonaController::class, 'verifyDocuments'])->name('admin.verify-documents');
    Route::delete('/admin/verify-documents/{document}', [ZonaController::class, 'deleteDocument'])->name('admin.delete-document');
    Route::get('/admin/manage-profile-pictures', [ZonaController::class, 'manageProfilePictures'])->name('admin.manage-profile-pictures');
    Route::post('/admin/update-profile-picture/{user}', [ZonaController::class, 'updateProfilePicture'])->name('admin.update-profile-picture');
    Route::delete('/admin/reject-profile-picture/{user}', [ZonaController::class, 'rejectProfilePicture'])->name('admin.reject-profile-picture');

    Route::post('/admin/document/{document}/approve', [ZonaController::class, 'approveDocument'])->name('admin.document.approve');
    Route::post('/admin/phone/{user}/approve', [ZonaController::class, 'approvePhone'])->name('admin.phone.approve');
    Route::post('/admin/phone/{user}/reject', [ZonaController::class, 'rejectPhone'])->name('admin.phone.reject');
    Route::post('/admin/phone/{user}/add', [ZonaController::class, 'addPhone'])->name('admin.phone.add');

    // Clientes y su contrato de servicio.
    Route::get('/admin/clientes', [ClientesController::class, 'index'])->name('admin.clientes.index');
    Route::get('/admin/clientes/nuevo', [ClientesController::class, 'create'])->name('admin.clientes.create');
    Route::post('/admin/clientes', [ClientesController::class, 'store'])->name('admin.clientes.store');
    Route::get('/admin/clientes/{cliente}', [ClientesController::class, 'show'])->whereNumber('cliente')->name('admin.clientes.show');
    Route::get('/admin/clientes/{cliente}/editar', [ClientesController::class, 'edit'])->whereNumber('cliente')->name('admin.clientes.edit');
    Route::patch('/admin/clientes/{cliente}', [ClientesController::class, 'update'])->whereNumber('cliente')->name('admin.clientes.update');
    Route::delete('/admin/clientes/{cliente}', [ClientesController::class, 'destroy'])->whereNumber('cliente')->name('admin.clientes.destroy');
    Route::get('/admin/clientes/{cliente}/contratos/nuevo', [ContratosServicioController::class, 'create'])->whereNumber('cliente')->name('admin.contratos-servicio.create');
    Route::post('/admin/clientes/{cliente}/contratos', [ContratosServicioController::class, 'store'])->whereNumber('cliente')->name('admin.contratos-servicio.store');
    Route::get('/admin/contratos-servicio/{contratoServicio}/editar', [ContratosServicioController::class, 'edit'])->whereNumber('contratoServicio')->name('admin.contratos-servicio.edit');
    Route::patch('/admin/contratos-servicio/{contratoServicio}', [ContratosServicioController::class, 'update'])->whereNumber('contratoServicio')->name('admin.contratos-servicio.update');
    Route::post('/admin/contratos-servicio/{contratoServicio}/terminar', [ContratosServicioController::class, 'terminar'])->whereNumber('contratoServicio')->name('admin.contratos-servicio.terminar');

    // Fase 2: puntos de control (mapa) y reportes.
    Route::get('/admin/puntos', [PuntoControlController::class, 'zonas'])->name('admin.puntos.zonas');
    Route::post('/admin/predios', [PuntoControlController::class, 'storePredio'])->name('admin.predios.store');
    Route::get('/admin/zonas/{zona}/puntos', [PuntoControlController::class, 'index'])->name('admin.puntos.index');
    Route::post('/admin/zonas/{zona}/puntos', [PuntoControlController::class, 'store'])->name('admin.puntos.store');
    Route::patch('/admin/puntos/{punto}', [PuntoControlController::class, 'update'])->name('admin.puntos.update');
    Route::post('/admin/puntos/{punto}/activo', [PuntoControlController::class, 'toggle'])->name('admin.puntos.toggle');

    Route::get('/admin/solicitudes', [SolicitudDemoController::class, 'index'])->name('admin.solicitudes.index');
    Route::post('/admin/solicitudes/{solicitud}/atendida', [SolicitudDemoController::class, 'atender'])->name('admin.solicitudes.atender');

    Route::get('/admin/turnos/ahora', [TurnosController::class, 'ahora'])->name('admin.turnos.ahora');
    Route::get('/admin/relevos', [TurnosController::class, 'relevos'])->name('admin.relevos');
    Route::post('/admin/turnos/{turno}/cerrar', [TurnosController::class, 'cerrar'])->name('admin.turnos.cerrar');
    Route::post('/admin/relevos/{relevo}/autorizar', [TurnosController::class, 'autorizar'])->name('admin.relevos.autorizar');
    Route::post('/admin/relevos/{relevo}/pedir-reporte', [TurnosController::class, 'pedirReporte'])->name('admin.relevos.pedir-reporte');
    Route::post('/admin/relevos/{relevo}/balance', [TurnosController::class, 'balance'])->name('admin.relevos.balance');
    Route::patch('/admin/predios/{zona}/hora-relevo', [TurnosController::class, 'horaRelevo'])->name('admin.predios.hora-relevo');

    Route::get('/admin/reportes', [ReporteController::class, 'index'])->name('admin.reportes.index');
    Route::get('/admin/reportes/pdf', [ReporteController::class, 'pdf'])->name('admin.reportes.pdf');
    Route::post('/admin/reportes/enlaces', [ReporteController::class, 'compartir'])->name('admin.reportes.compartir');
    Route::post('/admin/reportes/enlaces/{reporte}/anular', [ReporteController::class, 'revocar'])->name('admin.reportes.revocar');
    Route::get('/admin/evidencias/{tipo}/{id}', [ReporteController::class, 'evidencia'])
        ->whereIn('tipo', ['rondin', 'incidente'])->whereNumber('id')->name('admin.evidencias');
});

// Reporte público para el dueño del predio (sin cuenta). La firma y la
// vigencia se revisan dentro del controlador.
Route::middleware('throttle:300,1')->group(function () {
    Route::get('/r/{reporte}', [ReportePublicoController::class, 'show'])->name('reportes.publico');
    Route::get('/r/{reporte}/pdf', [ReportePublicoController::class, 'pdf'])->name('reportes.publico.pdf');
    Route::get('/r/{reporte}/fotos/{tipo}/{id}', [ReportePublicoController::class, 'foto'])
        ->whereIn('tipo', ['rondin', 'incidente'])->whereNumber('id')->name('reportes.publico.foto');
});

// Rutas de autenticación (Breeze)
require __DIR__.'/auth.php';
