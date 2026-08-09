<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent instead of Laravel's default ResetPassword when the recipient has
 * never accepted their invite (email_verified_at ainda nulo). Same token,
 * same route, mesma tela de "definir senha" — só o texto do e-mail muda,
 * de "redefinir" para "bem-vindo". Ver
 * docs/decisoes/009-convite-reaproveita-redefinicao-de-senha.md.
 */
class InviteToWorkspace extends Notification
{
    public function __construct(
        #[\SensitiveParameter] public string $token,
        public string $workspaceName,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject("Juris — convite para o escritório {$this->workspaceName}")
            ->greeting('Você foi convidado')
            ->line("Você foi convidado a entrar no {$this->workspaceName} no Juris.")
            ->action('Definir minha senha e entrar', $url)
            ->line('Se você não esperava este convite, pode ignorar este e-mail.');
    }
}
