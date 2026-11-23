<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests;

use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\SiganushkaOrderBundle;

final class SiganushkaOrderBundleTest extends TestCase
{
    public function testGetPath(): void
    {
        static::assertSame(\dirname(__DIR__), (new SiganushkaOrderBundle())->getPath());
    }
}
