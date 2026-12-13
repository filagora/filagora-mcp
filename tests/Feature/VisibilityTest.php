<?php

declare(strict_types=1);

use Filagora\Forums\Enums\ContentModerationStatus;
use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Mcp\ForumServer;
use Filagora\Mcp\Tools\ListForums;
use Filagora\Mcp\Tools\ReadThread;
use Filagora\Mcp\Tools\SearchThreads;
use Illuminate\Support\Facades\Gate;

it('lists only the forums a signed-out visitor can see', function () {
    forum('Open');
    foreach (ForumVisibility::cases() as $visibility) {
        if ($visibility !== ForumVisibility::PUBLIC) {
            forum('Hidden '.$visibility->value, $visibility);
        }
    }
    forum('Switched off', active: false);
    forum('In a group that is off', groupActive: false);

    ForumServer::tool(ListForums::class)->assertOk()->assertSee('Open')->assertDontSee(['Hidden', 'Switched off', 'group that is off']);
});

it('neither finds nor reads a thread a visitor cannot open', function (Closure $make) {
    $thread = $make();

    ForumServer::tool(SearchThreads::class, ['query' => 'sesame'])->assertOk()->assertDontSee('sesame-title');
    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])->assertHasErrors(['No such thread.'])->assertDontSee('sesame');
})->with([
    'registered only' => [fn () => thread(forum(visibility: ForumVisibility::REGISTERED), 'sesame-title', 'sesame')],
    'staff only' => [fn () => thread(forum(visibility: ForumVisibility::STAFF_ONLY), 'sesame-title', 'sesame')],
    'paid only' => [fn () => thread(forum(visibility: ForumVisibility::PAID_ONLY), 'sesame-title', 'sesame')],
    'paid or author' => [fn () => thread(forum(visibility: ForumVisibility::PAID_OR_AUTHOR), 'sesame-title', 'sesame')],
    'staff and author' => [fn () => thread(forum(visibility: ForumVisibility::STAFF_AUTHOR_ONLY), 'sesame-title', 'sesame')],
    'entitlement only' => [fn () => thread(forum(visibility: ForumVisibility::ENTITLEMENT_ONLY), 'sesame-title', 'sesame')],
    'inactive forum' => [fn () => thread(forum(active: false), 'sesame-title', 'sesame')],
    'inactive group' => [fn () => thread(forum(groupActive: false), 'sesame-title', 'sesame')],
    'pending thread' => [fn () => thread(forum(), 'sesame-title', 'sesame', ['moderation_status' => ContentModerationStatus::PENDING])],
    'rejected thread' => [fn () => thread(forum(), 'sesame-title', 'sesame', ['moderation_status' => ContentModerationStatus::REJECTED])],
    'rejected for good' => [fn () => thread(forum(), 'sesame-title', 'sesame', ['moderation_status' => ContentModerationStatus::REJECTED_FINAL])],
]);

it('answers a missing thread the same way as a hidden one', function () {
    ForumServer::tool(ReadThread::class, ['thread_id' => 999999])->assertHasErrors(['No such thread.']);
});

it('leaves out deleted, pending and rejected posts', function () {
    $thread = thread(forum(), body: 'first-visible');
    reply($thread, 'gone-deleted', ['is_deleted' => true]);
    reply($thread, 'gone-pending', ['moderation_status' => ContentModerationStatus::PENDING]);
    reply($thread, 'gone-rejected', ['moderation_status' => ContentModerationStatus::REJECTED]);

    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])->assertOk()->assertSee('first-visible')->assertDontSee('gone-');
});

it('shows a signed-in member of staff no more than a visitor', function () {
    $staff = member('boss');
    Gate::before(fn () => true);
    $hidden = thread(forum('Staff room', ForumVisibility::STAFF_ONLY), 'sesame-title', 'sesame', author: $staff);
    $pending = thread(forum('Open'), 'sesame-pending', 'sesame', ['moderation_status' => ContentModerationStatus::PENDING], $staff);

    ForumServer::actingAs($staff)->tool(ListForums::class)->assertDontSee('Staff room');
    ForumServer::actingAs($staff)->tool(SearchThreads::class, ['query' => 'sesame'])->assertDontSee(['sesame-title', 'sesame-pending']);
    ForumServer::actingAs($staff)->tool(ReadThread::class, ['thread_id' => $hidden->id])->assertHasErrors(['No such thread.']);
    ForumServer::actingAs($staff)->tool(ReadThread::class, ['thread_id' => $pending->id])->assertHasErrors(['No such thread.']);
});

it('names authors by username only', function () {
    $author = member('public-handle');
    $thread = thread(forum(), author: $author);

    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])->assertSee('public-handle')->assertDontSee(['Realname', '@example.test']);
    ForumServer::tool(SearchThreads::class, ['query' => 'checkout'])->assertSee('public-handle')->assertDontSee(['Realname', '@example.test']);
});
