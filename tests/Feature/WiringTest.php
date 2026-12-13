<?php

declare(strict_types=1);

use Filagora\Mcp\ForumMcpServiceProvider;
use Filagora\Mcp\ForumServer;
use Filagora\Mcp\Tests\Support\Closed;
use Filagora\Mcp\Tools\ReadThread;
use Filagora\Mcp\Tools\SearchThreads;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\postJson;

it('names a provider that exists for package discovery', function () {
    $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true);

    expect($composer['extra']['laravel']['providers'])->toBe([ForumMcpServiceProvider::class]);
});

it('is off unless the environment says on', function (?string $value, bool $on) {
    $value === null ? putenv('FILAGORA_MCP_ENABLED') : putenv('FILAGORA_MCP_ENABLED='.$value);

    try {
        expect((require __DIR__.'/../../config/filagora-mcp.php')['enabled'])->toBe($on);
    } finally {
        putenv('FILAGORA_MCP_ENABLED');
    }
})->with([[null, false], ['off', false], ['no', false], ['0', false], ['true', true], ['1', true]]);

it('counts requests with bad headers against the limit', function () {
    config(['filagora-mcp.throttle.per_minute' => 1]);
    $ping = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'];

    postJson('/mcp/forum', $ping)->assertOk();
    postJson('/mcp/forum', $ping, ['Mcp-Method' => 'tools/list'])->assertStatus(429);
});

it('shares one allowance across an IPv6 network', function () {
    config(['filagora-mcp.throttle.per_minute' => 1]);
    $ping = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'];

    $this->withServerVariables(['REMOTE_ADDR' => '2001:db8::1'])->postJson('/mcp/forum', $ping)->assertOk();
    $this->withServerVariables(['REMOTE_ADDR' => '2001:db8::2'])->postJson('/mcp/forum', $ping)->assertStatus(429);
    $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:0:1::1'])->postJson('/mcp/forum', $ping)->assertOk();
});

it('takes an empty forum id as no forum', function () {
    thread(forum(), 'PayPal checkout error');

    ForumServer::tool(SearchThreads::class, ['query' => 'paypal', 'forum_id' => ''])->assertSee('PayPal checkout error');
});

it('does not show a username that is an email address', function () {
    $thread = thread(forum(), author: member('someone@example.test'));

    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])->assertSee('A member')->assertDontSee('@example.test');
});

it('runs the host middleware', function () {
    Route::aliasMiddleware('closed', Closed::class);
    config(['filagora-mcp.middleware' => ['closed'], 'filagora-mcp.path' => 'elsewhere']);
    (new ForumMcpServiceProvider(app()))->boot();

    postJson('/elsewhere', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])->assertStatus(503);
});
