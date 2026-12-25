<?php

namespace App\Providers;

use App\Support\CurrentProject;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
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
        Paginator::defaultView('vendor.pagination.crm');
        View::composer('layouts.crm', function ($view): void {
            $currentProject = app(CurrentProject::class);
            $view->with('availableProjects', $currentProject->projects())
                ->with('currentProject', $currentProject->current());
        });
    }
}
