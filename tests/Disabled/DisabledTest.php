<?php

declare(strict_types=1);

use function Pest\Laravel\postJson;

it('has no endpoint until it is switched on', function () {
    postJson('/mcp/forum', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])->assertNotFound();
});
