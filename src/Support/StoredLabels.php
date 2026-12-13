<?php

declare(strict_types=1);

namespace Filagora\Mcp\Support;

use Filagora\Mcp\Contracts\Labels;

/**
 * Titles, names and descriptions as they are stored.
 */
final class StoredLabels implements Labels
{
    public function label(string $stored): string
    {
        return $stored;
    }

    public function description(string $stored): string
    {
        return $stored;
    }
}
