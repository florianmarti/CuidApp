<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Zona extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'user_id'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function contratos()
    {
        return $this->hasMany(Contrato::class, 'zona_id');
    }

    public function plan()
    {
        return $this->hasOne(Plan::class);
    }

    public function casas()
    {
        return $this->hasMany(Casa::class);
    }

    /**
     * Quién lleva la cobranza de la zona: quien la registró (el comité) o un admin.
     */
    public function gestionadaPor(User $user): bool
    {
        return $user->isAdmin() || (int) $this->user_id === (int) $user->id;
    }
}
