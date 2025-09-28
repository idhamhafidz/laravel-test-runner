<?php

namespace IdhamSumitro\LaravelTestRunner;

use Illuminate\Support\ServiceProvider;
use IdhamSumitro\LaravelTestRunner\Http\Controllers\TestRunnerController;

class LaravelTestRunnerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/test-runner.php',
            'test-runner'
        );

        // Register the controller
        $this->app->make(TestRunnerController::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Only enable in development environments
        if (!$this->isEnvironmentAllowed()) {
            return;
        }

        $this->loadRoutesFrom(__DIR__.'/../routes/test-runner.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'test-runner');

        // Publishing
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/test-runner.php' => config_path('test-runner.php'),
            ], 'test-runner-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/test-runner'),
            ], 'test-runner-views');
        }
    }

    /**
     * Check if the current environment allows the test runner
     */
    protected function isEnvironmentAllowed(): bool
    {
        $allowedEnvironments = config('test-runner.allowed_environments', ['local', 'development', 'testing']);

        return in_array(config('app.env'), $allowedEnvironments);
    }
}