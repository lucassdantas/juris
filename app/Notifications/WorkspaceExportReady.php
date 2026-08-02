<?php

namespace App\Notifications;

use App\Models\WorkspaceExport;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the admin who asked for it that the workspace export is ready — sino
 * (database channel) and e-mail, same pattern as DailyDeadlineDigest. The
 * link goes to the authenticated settings page, never to the file directly.
 */
class WorkspaceExportReady extends Notification
{
    public function __construct(public WorkspaceExport $export) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'workspace_export_ready',
            'title' => 'Sua exportação de dados está pronta.',
            'export_uuid' => $this->export->uuid,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Juris — sua exportação de dados está pronta')
            ->greeting('Exportação pronta')
            ->line('A exportação completa dos dados do seu escritório está pronta para download.')
            ->line('Ela fica disponível por 72 horas — depois disso, se precisar, é só pedir de novo.')
            ->action('Baixar agora', route('exports.index'))
            ->line('Se você não pediu essa exportação, avise outro administrador do escritório.');
    }
}
