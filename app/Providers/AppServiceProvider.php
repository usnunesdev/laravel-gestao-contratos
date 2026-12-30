<?php

namespace App\Providers;

use App\Models\Contract;
use App\Models\Document;
use App\Observers\ContractObserver;
use App\Observers\DocumentObserver;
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
        Contract::observe(ContractObserver::class);
        Document::observe(DocumentObserver::class);
    }
}
