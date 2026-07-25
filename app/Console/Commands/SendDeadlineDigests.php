<?php

namespace App\Console\Commands;

use App\Actions\Deadlines\SendDailyDeadlineDigests;
use Illuminate\Console\Command;

class SendDeadlineDigests extends Command
{
    protected $signature = 'deadlines:send-digest';

    protected $description = 'Envia o resumo diário de prazos (sino + e-mail) a cada usuário com prazos vencidos ou vencendo hoje.';

    public function handle(SendDailyDeadlineDigests $action): int
    {
        $action->execute();

        $this->info('Resumo de prazos enviado.');

        return self::SUCCESS;
    }
}
