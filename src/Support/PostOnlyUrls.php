<?php

declare(strict_types=1);

namespace Filagora\Mcp\Support;

use Filagora\Forums\Contracts\PostUrlResolver;
use Filagora\Forums\Models\Forum;
use Filagora\Forums\Models\Post;
use Filagora\Forums\Models\Thread;
use Filagora\Mcp\Contracts\ForumUrls;

/**
 * The default: only what the forums package can already answer, a post's address.
 */
class PostOnlyUrls implements ForumUrls
{
    public function __construct(private readonly PostUrlResolver $posts) {}

    public function forum(Forum $forum): ?string
    {
        return null;
    }

    public function thread(Thread $thread): ?string
    {
        return null;
    }

    public function post(Post $post): ?string
    {
        return $this->posts->url($post);
    }
}
