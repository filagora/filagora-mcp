<?php

declare(strict_types=1);

namespace Filagora\Mcp\Support;

use Illuminate\Http\Request;

/**
 * Whose allowance a request comes out of. One IPv6 subscriber holds a whole /64, so those count as one.
 * An IPv4 address carried inside an IPv6 one is still its own.
 */
final class ClientAddress
{
    public static function of(Request $request): string
    {
        $address = (string) $request->ip();
        $packed = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false ? false : inet_pton($address);

        if ($packed === false) {
            return $address;
        }

        // ::ffff:a.b.c.d is that IPv4 address; under 64:ff9b::/96 each whole address is one visitor.
        if (str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
            return (string) inet_ntop(substr($packed, 12));
        }

        return bin2hex(str_starts_with($packed, "\x00\x64\xff\x9b".str_repeat("\0", 8)) ? $packed : substr($packed, 0, 8));
    }
}
