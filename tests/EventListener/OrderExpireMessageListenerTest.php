<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\EventListener;

use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\Enum\OrderState;
use Siganushka\OrderBundle\EventListener\OrderExpireMessageListener;
use Siganushka\OrderBundle\Message\OrderExpireMessage;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

final class OrderExpireMessageListenerTest extends TestCase
{
    public function testPostFlushDispatchesPendingOrders(): void
    {
        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects(static::once())
            ->method('dispatch')
            ->with(static::callback(static function (Envelope $envelope): bool {
                $message = $envelope->getMessage();
                static::assertInstanceOf(OrderExpireMessage::class, $message);
                static::assertSame('ORDER-1', $message->getNumber());

                $stamp = $envelope->last(DelayStamp::class);
                static::assertInstanceOf(DelayStamp::class, $stamp);
                static::assertSame(60000, $stamp->getDelay());

                return true;
            }))
            ->willReturnArgument(0)
        ;

        $listener = new OrderExpireMessageListener($messageBus, 60);
        $listener((new MyOrder())->setNumber('ORDER-1'));
        $listener->postFlush();
    }

    public function testPostFlushSkipsOrdersWithoutNumber(): void
    {
        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects(static::never())->method('dispatch');

        $listener = new OrderExpireMessageListener($messageBus, 60);
        $listener(new MyOrder());
        $listener->postFlush();
    }

    public function testPostFlushSkipsNonPendingOrders(): void
    {
        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects(static::never())->method('dispatch');

        $listener = new OrderExpireMessageListener($messageBus, 60);
        $listener((new MyOrder())->setNumber('ORDER-1')->setState(OrderState::Completed));
        $listener->postFlush();
    }

    public function testPostFlushClearsPendingOrders(): void
    {
        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects(static::once())->method('dispatch')->willReturnArgument(0);

        $listener = new OrderExpireMessageListener($messageBus, 60);
        $listener((new MyOrder())->setNumber('ORDER-1'));
        $listener->postFlush();
        $listener->postFlush();
    }

    public function testOnClearClearsPendingOrders(): void
    {
        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects(static::never())->method('dispatch');

        $listener = new OrderExpireMessageListener($messageBus, 60);
        $listener((new MyOrder())->setNumber('ORDER-1'));
        $listener->onClear();
        $listener->postFlush();
    }

    public function testPostFlushDispatchesMultipleOrders(): void
    {
        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects(static::exactly(2))->method('dispatch')->willReturnArgument(0);

        $listener = new OrderExpireMessageListener($messageBus, 60);
        $listener((new MyOrder())->setNumber('ORDER-1'));
        $listener((new MyOrder())->setNumber('ORDER-2'));
        $listener->postFlush();
    }
}
