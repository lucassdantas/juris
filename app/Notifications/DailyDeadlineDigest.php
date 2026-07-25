<?php

namespace App\Notifications;

use App\Models\CalendarEvent;
use App\Support\Deadlines\DeadlineLabel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * The daily "o que vence hoje" digest — the same content feeds the sino
 * (database channel) and the morning e-mail (mail channel). Sent only to users
 * who actually have overdue or due-today deadlines.
 *
 * @property Collection<int, CalendarEvent> $overdue
 * @property Collection<int, CalendarEvent> $dueToday
 */
class DailyDeadlineDigest extends Notification
{
    /**
     * @param  Collection<int, CalendarEvent>  $overdue
     * @param  Collection<int, CalendarEvent>  $dueToday
     */
    public function __construct(
        public Collection $overdue,
        public Collection $dueToday,
    ) {}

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
            'type' => 'deadline_digest',
            'title' => $this->title(),
            'overdue_count' => $this->overdue->count(),
            'due_today_count' => $this->dueToday->count(),
            'items' => $this->items()->all(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Juris — seus prazos de hoje')
            ->greeting('Prazos de hoje')
            ->line($this->title());

        foreach ($this->items() as $item) {
            $where = $item['case'] ? " · {$item['case']}" : '';
            $mail->line("• {$item['label']}: {$item['title']}{$where}");
        }

        return $mail
            ->action('Abrir o Meu Dia', url('/dashboard'))
            ->line('Confira e cumpra o que estiver em aberto.');
    }

    private function title(): string
    {
        $overdue = $this->overdue->count();
        $today = $this->dueToday->count();

        $parts = [];

        if ($overdue > 0) {
            $parts[] = $overdue.' '.($overdue === 1 ? 'prazo vencido' : 'prazos vencidos');
        }

        if ($today > 0) {
            $parts[] = $today.' '.($today === 1 ? 'vence hoje' : 'vencem hoje');
        }

        return $parts === [] ? 'Nenhum prazo em aberto.' : 'Você tem '.implode(' e ', $parts).'.';
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function items(): Collection
    {
        return $this->overdue
            ->concat($this->dueToday)
            ->map(fn (CalendarEvent $event) => [
                'title' => $event->title,
                'label' => DeadlineLabel::for($event->type, $event->starts_at, $event->completed_at, now()),
                'date' => $event->starts_at->toDateString(),
                'case' => $event->legalCase?->title,
            ])
            ->values();
    }
}
