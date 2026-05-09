<?php

namespace App\Jobs;

use App\Models\FinancialEntry;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class Up $dateFinancialStatusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        FinancialEntry::where('status', 'pendente')
            ->where('due_ $date', '<', Carbon::today())
            ->up $date(['status' => 'atrasado']);
    }
}
