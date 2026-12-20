<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    /**
     * Campos que se pueden llenar "en masa" (User::create / ->update con un array).
     *
     * Quitamos de aquí role, is_suspended, is_inactive, is_confirmed,
     * confirmation_token, phone_verified y profile_picture_approved. Son campos de
     * permisos: si algún día un formulario pasara $request->all() por error,
     * nadie podría hacerse admin o desuspenderse solo. Donde el código sí debe
     * cambiarlos, usa forceFill() a propósito.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'profile_picture',
        'address',
        'phone_number',
        'sobrenombre',
        'contacto_emergencia_nombre',
        'contacto_emergencia_telefono',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'confirmation_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_confirmed' => 'boolean',
        'is_suspended' => 'boolean',
        'is_inactive' => 'boolean',
        'phone_verified' => 'boolean',
        'profile_picture_approved' => 'boolean',
    ];

    /**
     * Documentos que el admin debe aprobar antes de que un guardia pueda
     * registrar rondines (Fase 2).
     */
    public const DOCUMENTOS_EXPEDIENTE = [Document::IDENTIFICACION, 'Antecedentes penales', 'Selfie'];

    /**
     * Lo que le falta al expediente del guardia, en palabras para mostrarle.
     * Lista vacía = expediente completo.
     *
     * @return list<string>
     */
    public function faltantesDelExpediente(): array
    {
        $faltan = [];
        $aprobados = $this->documents()->where('verified', true)->pluck('type')->all();

        $nombres = [Document::IDENTIFICACION => 'Identificación oficial aprobada (INE, licencia o pasaporte)', 'Antecedentes penales' => 'Antecedentes penales aprobados', 'Selfie' => 'Foto (selfie) aprobada'];
        foreach (self::DOCUMENTOS_EXPEDIENTE as $tipo) {
            if (! in_array($tipo, $aprobados, true)) {
                $faltan[] = $nombres[$tipo];
            }
        }

        if (! $this->phone_verified) {
            $faltan[] = 'Teléfono verificado por el admin';
        }

        if (blank($this->contacto_emergencia_nombre) || blank($this->contacto_emergencia_telefono)) {
            $faltan[] = 'Contacto de emergencia (en tu perfil)';
        }

        return $faltan;
    }

    /** Los tres estados de un guardia, con su texto y su explicación para el admin. */
    public const ESTADOS_GUARDIA = [
        'activo' => ['Activo', 'Puede recibir ofertas y registrar rondines.'],
        'suspendido' => ['Suspendido', 'Pausa temporal: no entra a la app ni registra rondines hasta que lo reactives. Su contrato sigue, sin turno.'],
        'inactivo' => ['Dado de baja', 'Baja definitiva: no entra a la app y sus contratos se terminaron.'],
    ];

    /** Un solo estado para todo el sistema: activo, suspendido o inactivo (dado de baja). */
    public function estadoGuardia(): string
    {
        if ($this->is_inactive) {
            return 'inactivo';
        }

        return $this->is_suspended ? 'suspendido' : 'activo';
    }

    public function estaActivo(): bool
    {
        return $this->estadoGuardia() === 'activo';
    }

    /** Guardias que hoy pueden trabajar: ni suspendidos ni dados de baja. */
    public function scopeGuardiasActivos($query)
    {
        return $query->where('role', 'vigilador')->where('is_suspended', false)->where('is_inactive', false);
    }

    /** Un guardia puede hacer rondines si está activo y su expediente está completo. */
    public function puedeHacerRondines(): bool
    {
        return $this->role === 'vigilador'
            && ! $this->is_suspended
            && ! $this->is_inactive
            && $this->faltantesDelExpediente() === [];
    }

    /** Contratos vigentes de este guardia (normalmente uno). */
    public function contratosVigentes()
    {
        return Contrato::vigente()->where('vigilador_id', $this->id)->with('zona')->orderBy('start_date')->get();
    }

    public function contratoVigenteEn(int $zonaId): ?Contrato
    {
        return Contrato::vigente()->where('vigilador_id', $this->id)->where('zona_id', $zonaId)->first();
    }

    /** Lo que se estampa en sus fotos: el sobrenombre o "Nombre A." */
    public function nombreParaFoto(): string
    {
        if (filled($this->sobrenombre)) {
            return $this->sobrenombre;
        }

        $partes = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $nombre = $partes[0] ?? 'Guardia';
        $apellido = $partes[1] ?? '';

        return $apellido !== '' ? $nombre.' '.mb_substr($apellido, 0, 1).'.' : $nombre;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Un vigilador puede recibir ofertas si: tiene ese rol, no está suspendido
     * ni inactivo, y el admin ya le aprobó al menos un documento.
     */
    public function canReceiveOffers(): bool
    {
        return $this->role === 'vigilador'
            && ! $this->is_suspended
            && ! $this->is_inactive
            && $this->documents()->where('verified', true)->exists();
    }

    /**
     * Guarda el token de confirmación de correo como hash (sha256).
     * El token en claro solo viaja en el correo; si alguien lee la base de
     * datos, no puede usarlo para confirmar cuentas ajenas.
     */
    public static function hashConfirmationToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function zonas()
    {
        return $this->hasMany(Zona::class);
    }
    public function hasVerifiedEmail()
    {
        return (bool) $this->is_confirmed;
    }


    public function contratos()
    {
        return $this->hasMany(Contrato::class, 'vigilador_id');
    }
    public function documents()
    {
        return $this->hasMany(Document::class);
    }
}
