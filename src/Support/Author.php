<?php

declare(strict_types=1);

namespace Filagora\Mcp\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * The one name an author is given here. There is no fall-back to a real name or an email address.
 */
final class Author
{
    public static function name(?Model $user): string
    {
        $name = $user === null ? '' : trim(Plain::text((string) $user->getAttribute((string) config('filagora-mcp.author_attribute'))));

        // Old imported accounts may use an email address as their username.
        return $name === '' || str_contains($name, '@') ? 'A member' : $name;
    }
}
