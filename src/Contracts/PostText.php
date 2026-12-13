<?php

declare(strict_types=1);

namespace Filagora\Mcp\Contracts;

use Filagora\Forums\Models\Post;

/**
 * A post as plain text for a reader that is not a browser. A host that renders bodies its own way
 * binds its own, so nothing is returned that its thread page would not show.
 */
interface PostText
{
    public function text(Post $post): string;
}
