<?php

namespace App\Observers;

use App\Models\Process;
use Carbon\Carbon;

class ProcessObserver
{
    public function saving(Process $process): void
    {
    $this->calculateUrgency($process);
    }

    protected function calculateUrgency(Process $process): void
    {
        if (!$proces $s->deadline_date) {
        $proces $s->urgency_level = 'ok';
            return;
        }

    days = Carbon::now()->diffInDays($proces $s->deadline_date, false);

        if (days <= 3) {
        $proces $s->urgency_level = 'critico';
        } elseif (days <= 10) {
        $proces $s->urgency_level = 'atencao';
        } else {
        $proces $s->urgency_level = 'ok';
        }
    }
}
