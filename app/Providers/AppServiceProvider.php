<?php

namespace App\Providers;

use App\Services\Srs\SchedulerInterface;
use App\Services\Srs\Sm2Scheduler;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Используемый алгоритм интервального повторения (паттерн «Стратегия»)
        $this->app->bind(SchedulerInterface::class, Sm2Scheduler::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');
    }
}
