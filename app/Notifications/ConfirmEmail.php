<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Correo con el enlace para confirmar la cuenta. Sin confirmarlo no se puede entrar. */
class ConfirmEmail extends Notification
{
    use Queueable;

    public $token;

    public function __construct($token)
    {
        $this->token = $token;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $siguiente = $notifiable->role === 'vigilador'
            ? 'Después, sube tus documentos en Mi perfil. El administrador los revisa antes de ofrecerte un predio.'
            : 'Después, crea tu predio y pide tu servicio de vigilancia desde tu panel.';

        return (new MailMessage)
            ->subject('Confirma tu correo para entrar a CuidApp')
            ->greeting('¡Hola, '.$notifiable->name.'!')
            ->line('Gracias por registrarte en CuidApp. Toca el botón para confirmar que este correo es tuyo.')
            ->action('Confirmar mi correo', route('email.confirm', ['token' => $this->token]))
            ->line($siguiente)
            ->line('Si tú no creaste esta cuenta, ignora este correo.');
    }
}
