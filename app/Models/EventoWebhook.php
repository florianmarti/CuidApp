<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventoWebhook extends Model
{
    protected $table = 'eventos_webhook';

    protected $fillable = ['stripe_event_id', 'tipo', 'procesado_el'];

    protected $casts = ['procesado_el' => 'datetime'];
}
