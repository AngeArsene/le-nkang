<?php

namespace App\Providers;

use App\Http\Middleware\AssignVisitorId;
use App\ValueObjects\VisitorId;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * Configure application-scoped bindings and bootstrapping.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @throws RuntimeException If the request has no visitor identifier.
     */
    public function register(): void
    {
        $this->app->scoped(VisitorId::class, function (Application $app): VisitorId {
            $value = $app->make('request')->attributes->get('visitor_id');

            if (! $value instanceof VisitorId && ! is_string($value)) {
                throw new RuntimeException('No visitor ID on this request. Is '.AssignVisitorId::class.' running?');
            }

            return $value instanceof VisitorId ? $value : new VisitorId($value);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
