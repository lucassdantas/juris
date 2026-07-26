<?php

namespace App\Notifications;

use App\Models\CalendarEvent;
use App\Support\Deadlines\DeadlineLabel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * The daily "o que vence hoje" digest — the same content feeds the sino
 * (database channel) and the morning e-mail (mail channel). Sent only to
 * workspaces that actually have overdue or due-today deadlines.
 *
 * The list is split in two for each recipient: "Seus prazos" first, then "Do
 * escritório". Everyone still receives EVERY deadline of the firm — the split
 * fights the noise that makes a long digest go unread, without hiding a
 * deadline from anyone. In a legal system a missed deadline is the worst
 * possible error, so nothing here filters items away.
 *
 * @property Collection<int, CalendarEvent> $overdue
 * @property Collection<int, CalendarEvent> $dueToday
 */
class DailyDeadlineDigest extends Notification
{
    /**
     * @param  Collection<int, CalendarEvent>  $overdue
     * @param  Collection<int, CalendarEvent>  $dueToday
     * @param  list<int>  $mine  ids of the events that belong to the recipient
     */
    public function __construct(
        public Collection $overdue,
        public Collection $dueToday,
        public array $mine = [],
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
        $items = $this->items();

        return [
            'type' => 'deadline_digest',
            'title' => $this->title(),
            'overdue_count' => $this->overdue->count(),
            'due_today_count' => $this->dueToday->count(),
            'mine_count' => $items->where('mine', true)->count(),
            'items' => $items->all(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $items = $this->items();
        $mine = $items->where('mine', true);
        $office = $items->where('mine', false);

        $mail = (new MailMessage)
            ->subject('Juris — prazos de hoje')
            ->greeting('Prazos de hoje')
            ->line($this->title());

        if ($mine->isNotEmpty()) {
            $mail->line('**Seus prazos**');
            $this->appendItems($mail, $mine);
        }

        if ($office->isNotEmpty()) {
            // Labelled "também" when the recipient already saw their own, so
            // the second block reads as context, not as a second to-do list.
            $mail->line($mine->isEmpty() ? '**Do escritório**' : '**Também no escritório**');
            $this->appendItems($mail, $office);
        }

        return $mail
            ->action('Abrir o Meu Dia', url('/dashboard'))
            ->line('Confira e cumpra o que estiver em aberto.');
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     */
    private function appendItems(MailMessage $mail, Collection $items): void
    {
        foreach ($items as $item) {
            $where = $item['case'] ? " · {$item['case']}" : '';
            $mail->line("• {$item['label']}: {$item['title']}{$where}");
        }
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

        return $parts === [] ? 'Nenhum prazo em aberto.' : 'O escritório tem '.implode(' e ', $parts).'.';
    }

    /**
     * Every deadline, the recipient's own ones first.
     *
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
                'mine' => in_array($event->id, $this->mine, true),
            ])
            ->sortByDesc('mine')
            ->values();
    }
}
