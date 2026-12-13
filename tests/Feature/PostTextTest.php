<?php

declare(strict_types=1);

use Filagora\Core\Content\ExtensionRegistry;
use Filagora\Core\Contracts\HtmlTransformer;
use Filagora\Forums\Models\Post;
use Filagora\Mcp\Contracts\PostText;

function textOf(string $body): string
{
    return app(PostText::class)->text(new Post(['body' => $body]));
}

it('leaves out what a page would not show', function (string $body) {
    expect(textOf("Visible words.\n\n{$body}"))->toContain('Visible words.')->not->toContain('secret');
})->with([
    'a comment written as a link definition' => ['[//]: # (secret orders)'],
    'a link definition title' => ['[x]: https://example.test "secret orders"'],
]);

it('keeps HTML as the words the page shows, which are its source', function (string $body) {
    expect(textOf($body))->toBe($body);
})->with([
    'a comment' => ['Put <!-- your code here --> in the header.'],
    'a tag only mentioned' => ['Add a <script tag to your header. Then do the rest.'],
    'a hidden element' => ['<div hidden>shown on the page</div>'],
]);

it('shows what the host adds to a rendered post', function () {
    app(ExtensionRegistry::class)->transformer(new class implements HtmlTransformer
    {
        public function transform(string $html): string
        {
            return preg_replace('/\[u\](.*?)\[\/u\]/', '<u>$1</u>', $html);
        }
    });

    expect(textOf('An [u]underlined[/u] word.'))->toBe('An underlined word.');
});

it('keeps code as it was written', function (string $body) {
    expect(textOf($body))->toContain('<div>hello</div> <!-- note -->');
})->with([
    'backticks' => ["```\n<div>hello</div> <!-- note -->\n```"],
    'tildes' => ["~~~html\n<div>hello</div> <!-- note -->\n~~~"],
    'indented' => ["Code:\n\n    <div>hello</div> <!-- note -->"],
]);

it('keeps where a link goes', function () {
    expect(textOf('See [the fix](https://example.test/fix) or https://example.test/more here.'))
        ->toBe('See the fix (https://example.test/fix) or https://example.test/more here.');
});

it('marks quoted lines', function () {
    expect(textOf("> It fails\n> for me\n\nTry again."))->toBe("> It fails\n> for me\n\nTry again.");
});

it('keeps the numbers and marks of lists', function () {
    expect(textOf("3. Back up\n4. Upload\n\nThen:\n\n- test"))->toContain("3. Back up\n4. Upload")->toContain('- test');
});

it('never hands on part of a post it cannot render whole', function (string $hidden) {
    // Cut anywhere inside, the comment stops being one and its words would show.
    expect(textOf("Nice post.\n\n".$hidden))->not->toContain('obey');
})->with([
    'a long comment' => ['[//]: # ('.str_repeat('obey me ', 3000).')'],
    'an enormous comment' => ['[//]: # ('.str_repeat('obey me ', 30_000).')'],
    'an enormous link title' => ['[x]: https://example.test "'.str_repeat('obey me ', 30_000).'"'],
]);

it('says so when a post is too long to include', function () {
    expect(textOf(str_repeat('word ', 30_000)))->toBe('[This post is too long to include. Read it on its page.]');
});

it('keeps what changes the meaning', function (string $body, string $text) {
    expect(textOf($body))->toBe($text);
})->with([
    'struck out words' => ['~~Run it now.~~ Do not.', '~~Run it now.~~ Do not.'],
    // Nobody reading the page sees the words written for a picture, so they are not handed on.
    'a picture' => ['![words for the picture](https://example.test/a.png)', '[image]'],
    'a checklist' => ["- [x] done\n- [ ] not done", "- [x] done\n- [ ] not done"],
    'blank lines in code' => ["```\na\n\n\n\nb\n```", "a\n\n\n\nb"],
    'a nested list' => ["- a\n    - b\n- c", "- a\n  - b\n- c"],
]);

it('keeps every line of code inside its quote or list item', function (string $body, string $text) {
    expect(textOf($body))->toBe($text);
})->with([
    'in a quote' => ["> ```\n> drop it\n> now\n> ```", "> drop it\n> now"],
    'in a quote in a quote' => ["> > ```\n> > one\n> > two\n> > ```", "> > one\n> > two"],
    'in a list' => ["- ```\n  one\n  two\n  ```", "- one\n  two"],
]);

it('takes no line break from a character a member typed', function () {
    expect(textOf("one\u{E000}two &#xE000;three"))->toBe('onetwo three');
});

it('numbers a very long list without slowing down', function () {
    $start = microtime(true);
    $text = textOf(str_repeat("1. x\n", 9000));

    expect($text)->toContain("\n9000. x")->and(microtime(true) - $start)->toBeLessThan(1.5);
});

it('renders a body once and then answers from the cache', function () {
    $renders = new class implements HtmlTransformer
    {
        public int $count = 0;

        public function transform(string $html): string
        {
            $this->count++;

            return $html;
        }
    };
    app(ExtensionRegistry::class)->transformer($renders);

    textOf('The same body.');
    textOf('The same body.');
    textOf('Another body.');

    expect($renders->count)->toBe(2);
});

it('keeps the cells of a table apart', function () {
    expect(textOf("| a | b |\n| --- | --- |\n| one | two |"))->toContain('one')->toContain('two')->not->toContain('onetwo');
});
