<?php

declare(strict_types=1);

namespace Filagora\Mcp;

use Filagora\Mcp\Contracts\ForumUrls;
use Filagora\Mcp\Contracts\Labels;
use Filagora\Mcp\Contracts\PostText;
use Filagora\Mcp\Support\ClientAddress;
use Filagora\Mcp\Support\PlainPostText;
use Filagora\Mcp\Support\PostOnlyUrls;
use Filagora\Mcp\Support\StoredLabels;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Facades\Mcp;

class ForumMcpServiceProvider extends ServiceProvider
{
    public const THROTTLE = 'filagora-mcp';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filagora-mcp.php', 'filagora-mcp');

        $this->app->bindIf(PostText::class, PlainPostText::class);
        $this->app->bindIf(ForumUrls::class, PostOnlyUrls::class);
        $this->app->bindIf(Labels::class, StoredLabels::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/filagora-mcp.php' => config_path('filagora-mcp.php')], 'filagora-mcp-config');
        }

        // Registered even when off: cached routes can outlive the switch, and they name it.
        RateLimiter::for(self::THROTTLE, static fn (Request $request): Limit => Limit::perMinute((int) config('filagora-mcp.throttle.per_minute'))->by(ClientAddress::of($request)));

        if (! config('filagora-mcp.enabled') || $this->app->routesAreCached()) {
            return;
        }

        // Outside the `web` group on purpose: no session, no cookies, no signed-in visitor.
        // A group, so that these run before the protocol's own checks: a refused request counts too.
        Route::middleware(['throttle:'.self::THROTTLE, ...(array) config('filagora-mcp.middleware')])
            ->group(fn () => Mcp::web((string) config('filagora-mcp.path'), ForumServer::class));
    }
}
