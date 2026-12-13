<?php

declare(strict_types=1);

namespace Filagora\Mcp\Tests\Support;

use Closure;
use Illuminate\Http\Request;

class Closed
{
    public function handle(Request $request, Closure $next): mixed
    {
        abort(503);
    }
}
