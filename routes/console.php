<?php

use App\Jobs\NotifyDeadlinesJob;
use App\Jobs\Up $dateFinancialStatusJob;
use App\Jobs\Up $dateUrgencyLevelJob;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new NotifyDeadlinesJob)->dailyAt('08:00');
Schedule::job(new Up $dateFinancialStatusJob)->dailyAt('00:05');
Schedule::job(new Up $dateUrgencyLevelJob)->dailyAt('00:01');
