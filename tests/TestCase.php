<?php

declare(strict_types=1);

namespace Filagora\Mcp\Tests;

use Filagora\Core\CoreServiceProvider;
use Filagora\Forums\ForumsServiceProvider;
use Filagora\Mcp\ForumMcpServiceProvider;
use Filagora\Mcp\Tests\Support\TestSupportServiceProvider;
use Filagora\Mcp\Tests\Support\TestUser;
use Filagora\Search\SearchServiceProvider;
use Laravel\Mcp\Server\McpServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected bool $enabled = true;

    protected function getPackageProviders($app): array
    {
        return [
            CoreServiceProvider::class,
            SearchServiceProvider::class,
            ForumsServiceProvider::class,
            McpServiceProvider::class,
            TestSupportServiceProvider::class,
            ForumMcpServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('filagora.user_model', TestUser::class);
        $app['config']->set('auth.providers.users.model', TestUser::class);
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('filagora-mcp.enabled', $this->enabled);
        // Rows made inside a test transaction are invisible to FULLTEXT.
        $app['config']->set('filagora-forums.search.fulltext', false);
    }
}
