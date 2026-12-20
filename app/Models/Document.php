<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    use HasFactory;

    /**
     * Tipos de documento aceptados. Antes "type" era texto libre; ahora solo
     * se acepta uno de esta lista (lo valida ProfileController).
     */
    /** INE, licencia de conducir o pasaporte. Antes se llamaba 'DNI' (ver migración). */
    public const IDENTIFICACION = 'Identificación oficial';

    public const TYPES = [self::IDENTIFICACION, 'Comprobante de dirección', 'Antecedentes penales', 'Selfie'];

    /** Los archivos nuevos van al disco privado (storage/app/private). */
    public const DISK = 'local';

    public const DIRECTORY = 'documents';

    protected $fillable = [
        'user_id',
        'file_path',
        'type',
        'verified',
    ];

    protected $casts = [
        'verified' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function storagePath(): string
    {
        return self::DIRECTORY.'/'.$this->file_path;
    }

    /**
     * Borra el archivo físico. Lo intenta en el disco privado y también en el
     * público, porque los archivos subidos antes de la Fase 0 pueden seguir
     * ahí hasta que se corra `php artisan documents:move-to-private`.
     */
    public function deleteFile(): void
    {
        Storage::disk(self::DISK)->delete($this->storagePath());
        Storage::disk('public')->delete($this->storagePath());
    }
}
