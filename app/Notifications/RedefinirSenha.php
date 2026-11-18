<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Link para criar uma senha nova. Aponta para a tela /redefinir-senha do frontend,
 * que devolve o token e o e-mail para POST /api/reset-password.
 */
class RedefinirSenha extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $link = Links::frontend('/redefinir-senha?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]));

        $minutos = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Redefinição de senha')
            ->greeting('Olá, '.Markdown::texto($notifiable->name).'!')
            ->line('Recebemos um pedido para redefinir a senha da sua conta no Freelance.')
            ->action('Criar nova senha', $link)
            ->line("Este link vale por {$minutos} minutos.")
            ->line('Se não foi você que pediu, ignore este e-mail: sua senha continua a mesma.');
    }
}
