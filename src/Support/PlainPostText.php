<?php

declare(strict_types=1);

namespace Filagora\Mcp\Support;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;
use Filagora\Core\Content\MarkdownRenderer;
use Filagora\Forums\Models\Post;
use Filagora\Mcp\Contracts\PostText;
use Illuminate\Support\Facades\Cache;

/**
 * The words of the post as its page shows them: the body goes through the same renderer, with the
 * host's additions, and the HTML is read back as plain text. Links keep their address, and quotes
 * and lists keep their marks.
 */
class PlainPostText implements PostText
{
    private const BLOCKS = ['p', 'div', 'tr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'pre', 'ul', 'ol', 'table', 'details', 'summary'];

    /**
     * A longer body is not rendered at all. It is never cut first: cut inside a hidden comment, the
     * comment stops being one and its words come out.
     */
    private const MAX_SOURCE = 50_000;

    /** Stands for a line break in code, so blank lines there are not tidied away. */
    private const CODE_BREAK = "\u{E000}";

    public function __construct(private readonly MarkdownRenderer $markdown) {}

    public function text(Post $post): string
    {
        $body = (string) $post->body;

        if (mb_strlen($body) > self::MAX_SOURCE) {
            return '[This post is too long to include. Read it on its page.]';
        }

        // Rendering costs far more than reading.
        return Cache::remember('filagora-mcp:text:v1:'.hash('sha256', $body), now()->addDay(), fn (): string => $this->plain($body));
    }

    private function plain(string $body): string
    {
        $document = HTMLDocument::createFromString('<!DOCTYPE html><body>'.$this->markdown->render($body), LIBXML_NOERROR, 'UTF-8');
        $text = $document->body === null ? '' : $this->read($document->body);
        $text = trim((string) preg_replace('/\n{3,}/', "\n\n", $text));

        return str_replace(self::CODE_BREAK, "\n", $text);
    }

    private function read(Node $node): string
    {
        $text = '';
        $parent = $node instanceof Element ? strtolower($node->localName) : '';
        // Counted on the way down the list: counting back from each item grows with its square.
        $number = $parent === 'ol' && $node->hasAttribute('start') ? (int) $node->getAttribute('start') : 1;

        foreach ($node->childNodes as $child) {
            if ($child instanceof Text) {
                // The line breaks between list items are the renderer's, not the writer's.
                $between = ($parent === 'ul' || $parent === 'ol') && trim($child->data) === '';
                $text .= $between ? '' : str_replace(self::CODE_BREAK, '', $child->data);

                continue;
            }

            if (! $child instanceof Element) {
                continue;
            }

            $name = strtolower($child->localName);

            if ($name === 'br') {
                // The renderer writes a line break of its own after the tag.
                $text .= str_starts_with((string) $child->nextSibling?->textContent, "\n") ? '' : "\n";

                continue;
            }

            $text .= match (true) {
                $name === 'a' => $this->link($child),
                $name === 'blockquote' => $this->quote($this->read($child)),
                $name === 'li' => $this->item($child, $parent === 'ol' ? $number++.'. ' : '- '),
                $name === 'td' || $name === 'th' => $this->read($child).' ',
                $name === 'del' || $name === 's' => '~~'.$this->read($child).'~~',
                $name === 'img' => '[image]',
                $name === 'input' && $child->getAttribute('type') === 'checkbox' => $child->hasAttribute('checked') ? '[x]' : '[ ]',
                $name === 'pre' => str_replace("\n", self::CODE_BREAK, rtrim($this->read($child), "\n"))."\n",
                in_array($name, self::BLOCKS, true) => rtrim($this->read($child), "\n")."\n",
                default => $this->read($child),
            };
        }

        return $text;
    }

    private function link(Element $link): string
    {
        $words = $this->read($link);
        $address = (string) $link->getAttribute('href');

        return preg_match('#^https?://#i', $address) !== 1 || $address === trim($words) ? $words : $words.' ('.$address.')';
    }

    private function quote(string $inside): string
    {
        return '> '.$this->indent(trim($inside), '> ')."\n";
    }

    private function item(Element $item, string $mark): string
    {
        // What runs on inside an item, a list of its own included, is indented under its mark.
        return $mark.$this->indent(trim($this->read($item)), '  ')."\n";
    }

    /** Puts the mark in front of every line after the first, those of code included. */
    private function indent(string $text, string $mark): string
    {
        return str_replace(["\n", self::CODE_BREAK], ["\n".$mark, self::CODE_BREAK.$mark], $text);
    }
}
