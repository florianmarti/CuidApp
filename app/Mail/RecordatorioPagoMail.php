<?php

namespace App\Mail;

use App\Models\Cargo;
use App\Models\RecordatorioPago;
use App\Support\Dinero;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RecordatorioPagoMail extends Mailable
{
    public function __construct(public Cargo $cargo, public string $tipo)
    {
    }

    public static function resumen(Cargo $cargo, string $tipo): string
    {
        $monto = Dinero::formato($cargo->restanteCentavos());
        $fecha = $cargo->vence_el->format('d/m/Y');

        return match ($tipo) {
            RecordatorioPago::PREVIO => "Tu cuota de {$cargo->concepto} ({$monto}) vence el {$fecha}.",
            RecordatorioPago::VENCIMIENTO => "Tu cuota de {$cargo->concepto} ({$monto}) venció el {$fecha}. Todavía estás a tiempo de pagarla.",
            default => "Tu cuota de {$cargo->concepto} ({$monto}) sigue pendiente desde el {$fecha}. Si ya pagaste en efectivo, avísale a tu comité.",
        };
    }

    public function envelope(): Envelope
    {
        $asunto = match ($this->tipo) {
            RecordatorioPago::PREVIO => 'Tu cuota de vigilancia vence pronto',
            RecordatorioPago::VENCIMIENTO => 'Tu cuota de vigilancia venció',
            default => 'Tu cuota de vigilancia sigue pendiente',
        };

        return new Envelope(subject: $asunto);
    }

    public function content(): Content
    {
        return new Content(text: 'emails.recordatorio-pago', with: [
            'resumen' => self::resumen($this->cargo, $this->tipo),
            'direccion' => $this->cargo->casa->direccion(),
            'zona' => $this->cargo->casa->zona->name,
            'url' => route('cuenta.index'),
        ]);
    }
}
