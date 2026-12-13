<?php

declare(strict_types=1);

return [
    // Off until the host says so: no endpoint is registered at all.
    'enabled' => filter_var(env('FILAGORA_MCP_ENABLED', false), FILTER_VALIDATE_BOOL),

    'path' => env('FILAGORA_MCP_PATH', 'mcp/forum'),

    // Added after the throttle, for instance the host's maintenance mode.
    'middleware' => [],

    'throttle' => [
        // Requests a minute from one address, and how many of those may be searches.
        'per_minute' => (int) env('FILAGORA_MCP_PER_MINUTE', 60),
        'searches_per_minute' => (int) env('FILAGORA_MCP_SEARCHES_PER_MINUTE', 20),
    ],

    // A post longer than this many characters is cut.
    'post_max_length' => 4000,

    // The user attribute an author is shown by. Never a real name or an email address.
    'author_attribute' => 'username',
];
