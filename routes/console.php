<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Resumo diário de prazos, às 7h no fuso do domínio (America/Sao_Paulo).
Schedule::command('deadlines:send-digest')
    ->dailyAt('07:00')
    ->timezone('America/Sao_Paulo');

// Limpa exportações de dados do workspace expiradas (72h de validade).
Schedule::command('exports:prune')
    ->hourly();
