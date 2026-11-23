<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\EventListener;

use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\Enum\OrderState;
use Siganushka\OrderBundle\EventListener\OrderStockModifierListener;
use Siganushka\OrderBundle\Stock\OrderStockModifierInterface;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;
use Symfony\Component\Workflow\Event\EnteredEvent;
use Symfony\Component\Workflow\Marking;

final class OrderStockModifierListenerTest extends TestCase
{
    public function testInvokeDecrementsStock(): void
    {
        $order = new MyOrder();

        $stockModifier = $this->createMock(OrderStockModifierInterface::class);
        $stockModifier->expects(static::once())->method('decrement')->with($order);

        (new OrderStockModifierListener($stockModifier))($order);
    }

    public function testIncrementIncrementsStock(): void
    {
        $order = new MyOrder();

        $stockModifier = $this->createMock(OrderStockModifierInterface::class);
        $stockModifier->expects(static::once())->method('increment')->with($order);

        $listener = new OrderStockModifierListener($stockModifier);
        $listener->increment(new EnteredEvent($order, new Marking([OrderState::Cancelled->value => 1])));
    }

    public function testGetSubscribedEvents(): void
    {
        static::assertSame([
            EnteredEvent::getName('order', OrderState::Cancelled->value) => 'increment',
        ], OrderStockModifierListener::getSubscribedEvents());
    }
}
