<?php

declare(strict_types=1);

namespace Filagora\Mcp\Support;

use Filagora\Forums\Models\Forum;
use Filagora\Forums\Models\Post;
use Filagora\Forums\Models\Thread;
use Filagora\Forums\Services\ForumAccess;
use Filagora\Forums\Support\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * What a signed-out visitor may see. Every tool asks here, and every question is put to
 * `ForumAccess` with no user, whoever made the request: there is no way to see more.
 */
class PublicForums
{
    public function __construct(private readonly ForumAccess $access) {}

    /**
     * @return Collection<int, Forum>
     */
    public function forums(): Collection
    {
        /** @var Collection<int, Forum> $forums */
        $forums = Models::class('forum')::query()
            ->with('group')
            ->whereIn('id', $this->access->forumScopeFor(null)->fullForumIds ?: [0])
            ->orderBy('forum_group_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $forums;
    }

    /**
     * The thread, or null when there is none or a visitor may not open it.
     */
    public function thread(int $id): ?Thread
    {
        $thread = Models::class('thread')::query()->with(['forum.group'])->find($id);

        if (! $thread instanceof Thread || ! $thread->forum instanceof Forum) {
            return null;
        }

        return $this->access->canViewForum($thread->forum, null) && $this->access->canAccessThread($thread, null) ? $thread : null;
    }

    /**
     * The thread's posts as its page shows them to a visitor, deleted ones left out.
     *
     * @return Builder<Post>
     */
    public function posts(Thread $thread): Builder
    {
        /** @var Builder<Post> $posts */
        $posts = Models::class('post')::query()
            ->where('thread_id', $thread->id)
            ->where('is_deleted', false);

        return $this->access->scopeVisiblePosts($posts, null)->orderBy('created_at')->orderBy('id');
    }
}
