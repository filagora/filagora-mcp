<?php

declare(strict_types=1);

use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Forums\Models\Forum;
use Filagora\Forums\Models\ForumGroup;
use Filagora\Forums\Models\Post;
use Filagora\Forums\Models\Thread;
use Filagora\Mcp\Tests\DisabledTestCase;
use Filagora\Mcp\Tests\Support\TestUser;
use Filagora\Mcp\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(DisabledTestCase::class)->use(RefreshDatabase::class)->in('Disabled');

function forum(string $name = 'General', ForumVisibility $visibility = ForumVisibility::PUBLIC, bool $active = true, bool $groupActive = true): Forum
{
    $group = ForumGroup::query()->firstOrCreate(
        ['slug' => $groupActive ? 'main' : 'off'],
        ['name' => $groupActive ? 'Main' : 'Off', 'is_active' => $groupActive],
    );

    return Forum::create(['forum_group_id' => $group->id, 'name' => $name, 'slug' => 'f-'.uniqid(), 'visibility' => $visibility, 'is_active' => $active]);
}

function member(string $username = 'sam'): TestUser
{
    $user = TestUser::make('Realname');
    $user->forceFill(['username' => $username])->save();

    return $user;
}

/**
 * A thread and its first post.
 *
 * @param  array<string, mixed>  $extra
 */
function thread(Forum $forum, string $title = 'Checkout error', string $body = 'The checkout fails.', array $extra = [], ?TestUser $author = null): Thread
{
    $author ??= member('u'.uniqid());
    $thread = Thread::create(array_merge(['forum_id' => $forum->id, 'author_id' => $author->id, 'title' => $title, 'slug' => 't-'.uniqid()], $extra));
    Post::create(['thread_id' => $thread->id, 'author_id' => $author->id, 'body' => $body]);

    return $thread->refresh();
}

/**
 * @param  array<string, mixed>  $extra
 */
function reply(Thread $thread, string $body, array $extra = [], ?TestUser $author = null): Post
{
    $author ??= member('u'.uniqid());

    return Post::create(array_merge(['thread_id' => $thread->id, 'author_id' => $author->id, 'body' => $body], $extra));
}
