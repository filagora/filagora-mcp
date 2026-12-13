<?php

declare(strict_types=1);

namespace Filagora\Mcp\Contracts;

use Filagora\Forums\Models\Forum;
use Filagora\Forums\Models\Post;
use Filagora\Forums\Models\Thread;

/**
 * Where the host's pages are. An address it has no page for is null and left out of the answer.
 */
interface ForumUrls
{
    public function forum(Forum $forum): ?string;

    public function thread(Thread $thread): ?string;

    public function post(Post $post): ?string;
}
