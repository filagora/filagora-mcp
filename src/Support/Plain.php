<?php

declare(strict_types=1);

namespace Filagora\Mcp\Support;

/**
 * Text somebody typed, without what a reader cannot see and an assistant still reads: control
 * characters, direction overrides, invisible spaces and fillers, the "tag" letters and variation
 * selectors. What emoji and some scripts need stays: the joiners (U+200C, U+200D), one U+FE0F, and
 * the Arabic number signs.
 */
final class Plain
{
    public static function text(string $value): string
    {
        $value = (string) preg_replace(
            '/(?![\x{0600}-\x{0605}\x{06DD}\x{070F}\x{08E2}\x{200C}\x{200D}])[\p{Cf}\x00-\x08\x0B-\x1F\x7F-\x{9F}\x{034F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180F}\x{2028}\x{2029}\x{3164}\x{FE00}-\x{FE0E}\x{FFA0}\x{E0000}-\x{E0FFF}]/u',
            '',
            mb_scrub($value, 'UTF-8'),
        );

        // One asks for the emoji form; a run of them is a way to hide data.
        return (string) preg_replace('/\x{FE0F}{2,}/u', "\u{FE0F}", $value);
    }
}
