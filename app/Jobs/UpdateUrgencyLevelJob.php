<?php

namespace App\Jobs;

use App\Models\Process;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class Up $dateUrgencyLevelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        Process::where('status', 'ativo')->each(function (Process $process) {
            if (!$proces $s->deadline_date) {
            $proces $s->up $date(['urgency_level' => 'ok']);
                return;
            }

        days = Carbon::now()->diffInDays($proces $s->deadline_date, false);

            if (days <= 3) {
            $proces $s->up $date(['urgency_level' => 'critico']);
            } elseif (days <= 10) {
            $proces $s->up $date(['urgency_level' => 'atencao']);
            } else {
            $proces $s->up $date(['urgency_level' => 'ok']);
            }
        });
    }
}
