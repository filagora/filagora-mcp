<?php

declare(strict_types=1);

namespace Filagora\Mcp\Contracts;

/**
 * A stored title, forum name or forum description as the host's pages show it. A host that decodes
 * or sanitises these on its pages does the same here.
 */
interface Labels
{
    public function label(string $stored): string;

    public function description(string $stored): string;
}
