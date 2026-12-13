<?php

declare(strict_types=1);

namespace Filagora\Mcp\Tools;

use Filagora\Forums\Models\Forum;
use Filagora\Mcp\Contracts\ForumUrls;
use Filagora\Mcp\Contracts\Labels;
use Filagora\Mcp\Support\Plain;
use Filagora\Mcp\Support\PublicForums;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('The public forums, with their ids. Use an id to search within one forum.')]
#[IsReadOnly]
class ListForums extends Tool
{
    protected string $name = 'list_forums';

    public function handle(PublicForums $forums, ForumUrls $urls, Labels $labels): ResponseFactory
    {
        return Response::structured([
            'forums' => $forums->forums()->map(fn (Forum $forum): array => array_filter([
                'id' => (int) $forum->id,
                'group' => Plain::text($labels->label((string) $forum->group?->getAttribute('name'))),
                'name' => Plain::text($labels->label((string) $forum->name)),
                'description' => Plain::text($labels->description((string) $forum->description)),
                'url' => $urls->forum($forum),
            ], static fn (mixed $value): bool => $value !== null && $value !== ''))->values()->all(),
        ]);
    }
}
