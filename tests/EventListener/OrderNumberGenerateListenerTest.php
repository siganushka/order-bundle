<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\EventListener;

use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\EventListener\OrderNumberGenerateListener;
use Siganushka\OrderBundle\Generator\OrderNumberGeneratorInterface;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;

final class OrderNumberGenerateListenerTest extends TestCase
{
    public function testInvokeGeneratesNumber(): void
    {
        $order = new MyOrder();

        $generator = $this->createMock(OrderNumberGeneratorInterface::class);
        $generator->expects(static::once())
            ->method('generate')
            ->with($order)
            ->willReturn('ORDER-1')
        ;

        (new OrderNumberGenerateListener($generator))($order);

        static::assertSame('ORDER-1', $order->getNumber());
    }

    public function testInvokeKeepsExistingNumber(): void
    {
        $order = (new MyOrder())->setNumber('ORDER-EXISTING');

        $generator = $this->createMock(OrderNumberGeneratorInterface::class);
        $generator->expects(static::never())->method('generate');

        (new OrderNumberGenerateListener($generator))($order);

        static::assertSame('ORDER-EXISTING', $order->getNumber());
    }
}
