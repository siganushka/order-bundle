<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Siganushka\OrderBundle\Enum\OrderStateTransition;
use Siganushka\OrderBundle\Message\OrderExpireMessage;
use Siganushka\OrderBundle\MessageHandler\OrderExpireMessageHandler;
use Siganushka\OrderBundle\Repository\OrderRepository;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;
use Symfony\Component\Workflow\WorkflowInterface;

final class OrderExpireMessageHandlerTest extends TestCase
{
    public function testInvokeAppliesExpireTransition(): void
    {
        $order = (new MyOrder())->setNumber('ORDER-1');

        $repository = $this->createMock(OrderRepository::class);
        $repository->expects(static::once())
            ->method('findOneByNumberWithLock')
            ->with('ORDER-1')
            ->willReturn($order)
        ;

        $workflow = $this->createMock(WorkflowInterface::class);
        $workflow->expects(static::once())
            ->method('can')
            ->with($order, OrderStateTransition::Expire->value)
            ->willReturn(true)
        ;
        $workflow->expects(static::once())
            ->method('apply')
            ->with($order, OrderStateTransition::Expire->value)
        ;

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('error');

        $this->createHandler($logger, $repository, $workflow)(new OrderExpireMessage('ORDER-1'));
    }

    public function testInvokeSkipsUnapplicableTransition(): void
    {
        $order = (new MyOrder())->setNumber('ORDER-1');

        $repository = $this->createMock(OrderRepository::class);
        $repository->method('findOneByNumberWithLock')->willReturn($order);

        $workflow = $this->createMock(WorkflowInterface::class);
        $workflow->expects(static::once())->method('can')->willReturn(false);
        $workflow->expects(static::never())->method('apply');

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('error');

        $this->createHandler($logger, $repository, $workflow)(new OrderExpireMessage('ORDER-1'));
    }

    public function testInvokeLogsWhenOrderNotFound(): void
    {
        $repository = $this->createMock(OrderRepository::class);
        $repository->expects(static::once())
            ->method('findOneByNumberWithLock')
            ->with('ORDER-1')
            ->willReturn(null)
        ;

        $workflow = $this->createMock(WorkflowInterface::class);
        $workflow->expects(static::never())->method('can');
        $workflow->expects(static::never())->method('apply');

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('error')
            ->with('Order expire handle error.', ['msg' => 'Order not found.'])
        ;

        $this->createHandler($logger, $repository, $workflow)(new OrderExpireMessage('ORDER-1'));
    }

    private function createHandler(
        LoggerInterface $logger,
        OrderRepository $repository,
        WorkflowInterface $workflow): OrderExpireMessageHandler
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $func) => $func($entityManager))
        ;

        return new OrderExpireMessageHandler($logger, $entityManager, $repository, $workflow);
    }
}
