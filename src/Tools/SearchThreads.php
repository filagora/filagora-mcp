<?php

declare(strict_types=1);

namespace Filagora\Mcp\Tools;

use Filagora\Forums\Models\Thread;
use Filagora\Forums\Search\ForumSearch;
use Filagora\Forums\Search\ForumSearchCriteria;
use Filagora\Mcp\Contracts\ForumUrls;
use Filagora\Mcp\Contracts\Labels;
use Filagora\Mcp\ForumServer;
use Filagora\Mcp\Support\Author;
use Filagora\Mcp\Support\ClientAddress;
use Filagora\Mcp\Support\Plain;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Find public forum threads by words in their title and posts, best matches first, 20 a page.')]
#[IsReadOnly]
class SearchThreads extends Tool
{
    private const MAX_PAGE = 50;

    protected string $name = 'search_threads';

    public function handle(Request $request, ForumSearch $search, ForumUrls $urls, Labels $labels): Response|ResponseFactory
    {
        $input = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:200'],
            'forum_id' => ['nullable', 'integer', 'min:1'],
            'since' => ['nullable', Rule::in(array_keys(ForumSearchCriteria::SINCE_OPTIONS))],
            'page' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PAGE],
        ]);

        // Counted first: the count goes up in one step, so requests sent together cannot all get through.
        if (RateLimiter::hit('filagora-mcp-search:'.ClientAddress::of(request())) > (int) config('filagora-mcp.throttle.searches_per_minute')) {
            return Response::error('Too many searches. Try again in a minute.');
        }

        // A null viewer: a signed-out visitor's results, whoever asked.
        $found = $search->threads(new ForumSearchCriteria(
            query: trim($input['query']),
            forumId: filled($input['forum_id'] ?? null) ? (int) $input['forum_id'] : null,
            since: $input['since'] ?? null,
            sort: 'relevance',
        ), null, (int) ($input['page'] ?? 1));

        return Response::structured([
            'notice' => ForumServer::NOTICE,
            'page' => $found->currentPage(),
            'pages' => min($found->lastPage(), self::MAX_PAGE),
            'total' => $found->total(),
            'threads' => $found->getCollection()->map(fn (Thread $thread): array => array_filter([
                'id' => (int) $thread->id,
                'title' => Plain::text($labels->label((string) $thread->title)),
                'forum' => Plain::text($labels->label((string) $thread->forum?->getAttribute('name'))),
                'started_by' => Author::name($thread->author),
                'started_at' => $thread->created_at?->toIso8601String(),
                'last_post_at' => $thread->last_post_at?->toIso8601String(),
                'replies' => (int) $thread->reply_count,
                'url' => $urls->thread($thread),
            ], static fn (mixed $value): bool => $value !== null))->values()->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('The words to look for.')->required(),
            'forum_id' => $schema->integer()->description('Only this forum (an id from list_forums).'),
            'since' => $schema->string()->enum(array_keys(ForumSearchCriteria::SINCE_OPTIONS))->description('Only threads active within this long.'),
            'page' => $schema->integer()->description('The page of results, from 1.'),
        ];
    }
}
