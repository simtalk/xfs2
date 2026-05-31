<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\CrawlerService;
use App\Services\NotificationService;
use App\Services\Logger;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Logger::class, function ($app) {
            return new Logger();
        });
        
        $this->app->singleton(CrawlerService::class, function ($app) {
            return new CrawlerService();
        });
        
        $this->app->singleton(NotificationService::class, function ($app) {
            return new NotificationService();
        });
    }

    public function boot(): void
    {
        //
    }
}