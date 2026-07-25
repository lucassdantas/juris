<?php

namespace App\Providers;

use App\Services\CompanyData\BrasilApiCompanyDataProvider;
use App\Services\CompanyData\CompanyDataProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Ports bound to concrete adapters. Swapping a provider is a change here,
     * never a change in the domain (see docs/arquitetura/visao-geral.md).
     */
    public function register(): void
    {
        $this->app->bind(CompanyDataProvider::class, BrasilApiCompanyDataProvider::class);
    }

    public function boot(): void
    {
        // Inertia props are plain objects, not a JSON:API envelope — a single
        // Resource embedded as a prop must not gain a `data` wrapper (paginated
        // collections are unaffected; that `data` key comes from the paginator).
        JsonResource::withoutWrapping();

        // Catches N+1 queries during development, before they reach production.
        Model::preventLazyLoading($this->app->isLocal());

        // Blocks mass assignment of attributes absent from $fillable instead
        // of silently ignoring them.
        Model::preventSilentlyDiscardingAttributes($this->app->isLocal());

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
