<?php

declare(strict_types=1);

use Filagora\Forums\Models\Forum;
use Filagora\Forums\Models\Post;
use Filagora\Forums\Models\Thread;
use Filagora\Mcp\Contracts\ForumUrls;
use Filagora\Mcp\ForumServer;
use Filagora\Mcp\Tools\ReadThread;
use Filagora\Mcp\Tools\SearchThreads;

it('finds a thread by its words, within one forum when asked', function () {
    $general = forum('General');
    $other = forum('Other');
    $found = thread($general, 'PayPal checkout error');
    thread($other, 'PayPal refunds');
    thread($general, 'Unrelated');

    ForumServer::tool(SearchThreads::class, ['query' => 'paypal'])->assertOk()->assertSee(['PayPal checkout error', 'PayPal refunds'])->assertDontSee('Unrelated');
    ForumServer::tool(SearchThreads::class, ['query' => 'paypal', 'forum_id' => $found->forum_id])->assertDontSee('PayPal refunds');
});

it('refuses a search without words', function () {
    ForumServer::tool(SearchThreads::class, ['query' => ' '])->assertHasErrors();
});

it('gives a thread twenty posts a page', function () {
    $thread = thread(forum(), body: 'post-number-1');
    foreach (range(2, 21) as $number) {
        reply($thread, "post-number-{$number}", ['created_at' => now()->addSeconds($number)]);
    }

    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])->assertSee('post-number-20')->assertDontSee('post-number-21');
    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id, 'page' => 2])->assertSee('post-number-21')->assertDontSee('post-number-20');
});

it('gives text without markup, keeping line breaks and code', function () {
    $thread = thread(forum(), body: "Hello **there**\n\n[//]: # (secret note)\n\n```php\n<?php echo '<b>';\n```");

    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])
        ->assertSee(['Hello there', "<?php echo '<b>';"])
        ->assertDontSee(['**', 'secret note']);
});

it('cuts a very long post and says so', function () {
    config(['filagora-mcp.post_max_length' => 50]);
    $thread = thread(forum(), body: str_repeat('a', 60).'the-tail');

    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])->assertSee('[cut]')->assertDontSee('the-tail');
});

it('says the content was written by members', function () {
    $thread = thread(forum());

    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])->assertSee('written by forum members');
    ForumServer::tool(SearchThreads::class, ['query' => 'checkout'])->assertSee('written by forum members');
});

it('gives the addresses the host answers with', function () {
    app()->bind(ForumUrls::class, fn () => new class implements ForumUrls
    {
        public function forum(Forum $forum): ?string
        {
            return 'https://example.test/forums/'.$forum->id;
        }

        public function thread(Thread $thread): ?string
        {
            return 'https://example.test/threads/'.$thread->id;
        }

        public function post(Post $post): ?string
        {
            return 'https://example.test/posts/'.$post->id;
        }
    });
    $thread = thread(forum());

    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])->assertStructuredContentPath('thread.url', 'https://example.test/threads/'.$thread->id)
        ->assertStructuredContentPath('posts.0.url', 'https://example.test/posts/'.$thread->posts()->value('id'));
});
