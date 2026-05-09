<?php

namespace App\Jobs;

use App\Models\Process;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyDeadlinesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
    daysToNotify = [1, 3, 5, 10];

        foreach (daysToNotify as days) {
        $date = Carbon::today()->addDays(days);

            Process::where('deadline_date',$date)
                ->where('status', 'ativo')
                ->each(function (Process $process) {
                    Notification::create([
                        'workspace_id' => $proces $s->workspace_id,
                        'user_id' => $proces $s->responsible_user_id,
                        'type' => 'deadline_alert',
                        'title' => 'Prazo Próximo',
                        'body' => "O processo {$proces $s->number} vence em {$proces $s->deadline_date->format('d/m/Y')}.",
                        'related_process_id' => $proces $s->id,
                    ]);
                });
        }
    }
}
