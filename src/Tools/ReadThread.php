<?php

declare(strict_types=1);

namespace Filagora\Mcp\Tools;

use Filagora\Forums\Models\Post;
use Filagora\Mcp\Contracts\ForumUrls;
use Filagora\Mcp\Contracts\Labels;
use Filagora\Mcp\Contracts\PostText;
use Filagora\Mcp\ForumServer;
use Filagora\Mcp\Support\Author;
use Filagora\Mcp\Support\Plain;
use Filagora\Mcp\Support\PublicForums;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Read a public forum thread, 20 posts a page, oldest first.')]
#[IsReadOnly]
class ReadThread extends Tool
{
    private const PER_PAGE = 20;

    protected string $name = 'read_thread';

    public function handle(Request $request, PublicForums $forums, ForumUrls $urls, PostText $text, Labels $labels): Response|ResponseFactory
    {
        $input = $request->validate([
            'thread_id' => ['required', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        $thread = $forums->thread((int) $input['thread_id']);

        // The same words for a thread that is not there and one that is not public.
        if ($thread === null) {
            return Response::error('No such thread.');
        }

        $posts = $forums->posts($thread)->with('author')->paginate(self::PER_PAGE, ['*'], 'page', (int) ($input['page'] ?? 1));
        $max = max(1, (int) config('filagora-mcp.post_max_length'));

        return Response::structured([
            'notice' => ForumServer::NOTICE,
            'thread' => array_filter([
                'id' => (int) $thread->id,
                'title' => Plain::text($labels->label((string) $thread->title)),
                'forum' => Plain::text($labels->label((string) $thread->forum?->getAttribute('name'))),
                'url' => $urls->thread($thread),
            ], static fn (mixed $value): bool => $value !== null),
            'page' => $posts->currentPage(),
            'pages' => $posts->lastPage(),
            'posts' => collect($posts->items())->map(function (Post $post) use ($thread, $urls, $text, $max): array {
                $post->setRelation('thread', $thread);
                // Cleaned here, so a host's own PostText is covered too.
                $body = Plain::text($text->text($post));

                return array_filter([
                    'author' => Author::name($post->author),
                    'posted_at' => $post->created_at?->toIso8601String(),
                    'text' => mb_strlen($body) > $max ? Str::substr($body, 0, $max).' [cut]' : $body,
                    'url' => $urls->post($post),
                ], static fn (mixed $value): bool => $value !== null);
            })->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'thread_id' => $schema->integer()->description('The thread id, from search_threads.')->required(),
            'page' => $schema->integer()->description('The page of posts, from 1.'),
        ];
    }
}
