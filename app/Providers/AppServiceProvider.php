<?php

namespace App\Providers;

use App\Models\Document;
use App\Models\FinancialEntry;
use App\Models\Person;
use App\Models\Process;
use App\Observers\AuditObserver;
use App\Observers\ProcessObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Process::observe(ProcessObserver::class);

        // Audit main models
        Process::observe(AuditObserver::class);
        FinancialEntry::observe(AuditObserver::class);
        Document::observe(AuditObserver::class);
        Person::observe(AuditObserver::class);
    }
}
