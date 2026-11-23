<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Message;

use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\Message\OrderExpireMessage;

final class OrderExpireMessageTest extends TestCase
{
    public function testGetNumber(): void
    {
        static::assertSame('ORDER-1', (new OrderExpireMessage('ORDER-1'))->getNumber());
    }
}
