<?php

declare(strict_types=1);

namespace Filagora\Mcp\Tests;

abstract class DisabledTestCase extends TestCase
{
    protected bool $enabled = false;
}
