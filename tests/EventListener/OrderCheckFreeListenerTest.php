<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\EventListener;

use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\Enum\OrderState;
use Siganushka\OrderBundle\Enum\OrderStateTransition;
use Siganushka\OrderBundle\EventListener\OrderCheckFreeListener;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrderItem;
use Siganushka\OrderBundle\Tests\Fixtures\Subject;
use Symfony\Component\Workflow\WorkflowInterface;

final class OrderCheckFreeListenerTest extends TestCase
{
    public function testInvokeConfirmsFreePendingOrder(): void
    {
        $order = new MyOrder();

        $workflow = $this->createMock(WorkflowInterface::class);
        $workflow->expects(static::once())
            ->method('apply')
            ->with($order, OrderStateTransition::Confirm->value)
        ;

        (new OrderCheckFreeListener($workflow))($order);
    }

    public function testInvokeIgnoresNonFreeOrder(): void
    {
        $order = new MyOrder();
        $order->addItem(new MyOrderItem(new Subject(id: 1, title: 'foo', price: 100), 1));

        $workflow = $this->createMock(WorkflowInterface::class);
        $workflow->expects(static::never())->method('apply');

        (new OrderCheckFreeListener($workflow))($order);
    }

    public function testInvokeIgnoresNonPendingOrder(): void
    {
        $order = (new MyOrder())->setState(OrderState::Completed);

        $workflow = $this->createMock(WorkflowInterface::class);
        $workflow->expects(static::never())->method('apply');

        (new OrderCheckFreeListener($workflow))($order);
    }
}
