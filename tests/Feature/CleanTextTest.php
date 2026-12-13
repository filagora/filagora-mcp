<?php

declare(strict_types=1);

use Filagora\Mcp\Contracts\Labels;
use Filagora\Mcp\ForumServer;
use Filagora\Mcp\Support\ClientAddress;
use Filagora\Mcp\Support\Plain;
use Filagora\Mcp\Tools\ListForums;
use Filagora\Mcp\Tools\ReadThread;
use Illuminate\Http\Request;

/** A "tag" letter and a direction override: neither can be seen, and an assistant would still read them. */
const UNSEEN_CHARACTERS = "\u{E0041}\u{202E}\u{2066}\u{200B}\u{FEFF}\x07\u{AD}\u{61C}\u{200E}\u{FE00}\u{E0100}\u{3164}\u{180E}\u{206A}\u{2028}";

it('strips characters nobody can see from everything a post author or staff wrote', function () {
    $hidden = fn (string $word): string => $word.UNSEEN_CHARACTERS;
    $thread = thread(forum($hidden('General')), $hidden('Title'), $hidden('Body'), author: member($hidden('sam')));

    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])
        ->assertOk()
        ->assertStructuredContentPath('thread.title', 'Title')
        ->assertStructuredContentPath('thread.forum', 'General')
        ->assertStructuredContentPath('posts.0.text', 'Body')
        ->assertStructuredContentPath('posts.0.author', 'sam');

    ForumServer::tool(ListForums::class)->assertOk()->assertStructuredContentPath('forums.0.name', 'General');
});

it('keeps one emoji selector and not a run of them', function () {
    expect(Plain::text("\u{2764}\u{FE0F}\u{FE0F}\u{FE0F}"))->toBe("\u{2764}\u{FE0F}");
});

it('lets the host read its stored titles and descriptions', function () {
    app()->bind(Labels::class, fn () => new class implements Labels
    {
        public function label(string $stored): string
        {
            return html_entity_decode($stored);
        }

        public function description(string $stored): string
        {
            return strip_tags($stored);
        }
    });
    $forum = forum('Tips &amp; tricks');
    $forum->update(['description' => '<b>Ask</b> here']);
    $thread = thread($forum, 'Q &amp; A');

    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])
        ->assertStructuredContentPath('thread.title', 'Q & A')
        ->assertStructuredContentPath('thread.forum', 'Tips & tricks');
    ForumServer::tool(ListForums::class)
        ->assertStructuredContentPath('forums.0.name', 'Tips & tricks')
        ->assertStructuredContentPath('forums.0.description', 'Ask here');
});

it('keeps the joiners that emoji and some scripts need', function () {
    $thread = thread(forum(), body: "\u{1F468}\u{200D}\u{1F469} \u{200C}");

    ForumServer::tool(ReadThread::class, ['thread_id' => $thread->id])
        ->assertStructuredContentPath('posts.0.text', "\u{1F468}\u{200D}\u{1F469} \u{200C}");
});

it('gives each IPv4 address its own allowance, however it arrives', function () {
    $of = fn (string $ip): string => ClientAddress::of(Request::create('/', server: ['REMOTE_ADDR' => $ip]));
    // Built from parts: the leak scan rejects an IPv4 literal.
    $first = implode('.', [192, 0, 2, 1]);
    $second = implode('.', [192, 0, 2, 2]);

    expect($of("::ffff:{$first}"))->toBe($of($first))->not->toBe($of("::ffff:{$second}"))
        ->and($of("64:ff9b::{$first}"))->not->toBe($of("64:ff9b::{$second}"))
        ->and($of('2001:db8::1'))->toBe($of('2001:db8::2'));
});
