<?php

declare(strict_types=1);

use function Pest\Laravel\postJson;

function rpc(string $method, array $params = []): array
{
    return ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params];
}

it('lists its three tools over HTTP', function () {
    $response = postJson('/mcp/forum', rpc('tools/list'))->assertOk();

    expect(collect($response->json('result.tools'))->pluck('name')->all())->toBe(['list_forums', 'search_threads', 'read_thread']);
});

it('throttles by address', function () {
    config(['filagora-mcp.throttle.per_minute' => 2]);

    postJson('/mcp/forum', rpc('ping'))->assertOk();
    postJson('/mcp/forum', rpc('ping'))->assertOk();
    postJson('/mcp/forum', rpc('ping'))->assertStatus(429);
});

it('throttles searches more tightly', function () {
    config(['filagora-mcp.throttle.searches_per_minute' => 1]);
    $search = rpc('tools/call', ['name' => 'search_threads', 'arguments' => ['query' => 'checkout']]);

    expect(postJson('/mcp/forum', $search)->json('result.isError'))->toBeFalse()
        ->and(postJson('/mcp/forum', $search)->json('result.content.0.text'))->toContain('Too many searches');
});
