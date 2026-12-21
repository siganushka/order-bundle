<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Stock;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\Exception\OutOfStockException;
use Siganushka\OrderBundle\Stock\OrderStockModifier;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrderItem;
use Siganushka\OrderBundle\Tests\Fixtures\StockableSubject;
use Siganushka\OrderBundle\Tests\Fixtures\Subject;

final class OrderStockModifierTest extends TestCase
{
    public function testDecrement(): void
    {
        $subject = new StockableSubject(id: 1, title: 'foo', price: 100, stock: 10);
        $order = $this->createOrder($subject, 3);

        (new OrderStockModifier($this->createEntityManager()))->decrement($order);

        static::assertSame(7, $subject->availableStock());
    }

    public function testIncrement(): void
    {
        $subject = new StockableSubject(id: 1, title: 'foo', price: 100, stock: 10);
        $order = $this->createOrder($subject, 3);

        (new OrderStockModifier($this->createEntityManager()))->increment($order);

        static::assertSame(13, $subject->availableStock());
    }

    public function testDecrementThrowsWhenOutOfStock(): void
    {
        $subject = new StockableSubject(id: 1, title: 'foo', price: 100, stock: 2);
        $order = $this->createOrder($subject, 3);

        try {
            (new OrderStockModifier($this->createEntityManager()))->decrement($order);
            static::fail('An OutOfStockException was expected.');
        } catch (OutOfStockException $exception) {
            static::assertSame('Resource #1 is out of stock.', $exception->getMessage());
            static::assertSame($subject, $exception->getSubject());
            static::assertSame(3, $exception->getQuantity());
        }
    }

    public function testDecrementSkipsNonStockableSubject(): void
    {
        $order = $this->createOrder(new Subject(id: 1, title: 'foo', price: 100), 3);

        $entityManager = $this->createEntityManager(false);
        $entityManager->expects(static::never())->method('refresh');

        (new OrderStockModifier($entityManager))->decrement($order);

        static::assertCount(1, $order->getItems());
    }

    public function testDecrementSkipsNullQuantity(): void
    {
        $subject = new StockableSubject(id: 1, title: 'foo', price: 100, stock: 10);
        $order = $this->createOrder($subject, null);

        (new OrderStockModifier($this->createEntityManager()))->decrement($order);

        static::assertSame(10, $subject->availableStock());
    }

    public function testDecrementSkipsNullStock(): void
    {
        $subject = new StockableSubject(id: 1, title: 'foo', price: 100);
        $order = $this->createOrder($subject, 3);

        (new OrderStockModifier($this->createEntityManager()))->decrement($order);

        static::assertNull($subject->availableStock());
    }

    public function testDecrementRefreshesSubjectInTransaction(): void
    {
        $subject = new StockableSubject(id: 1, title: 'foo', price: 100, stock: 10);
        $order = $this->createOrder($subject, 3);

        $entityManager = $this->createEntityManager();
        $entityManager->expects(static::once())
            ->method('refresh')
            ->with($subject, LockMode::PESSIMISTIC_WRITE)
        ;

        (new OrderStockModifier($entityManager))->decrement($order);

        static::assertSame(7, $subject->availableStock());
    }

    public function testDecrementThrowsWithoutActiveTransaction(): void
    {
        $subject = new StockableSubject(id: 1, title: 'foo', price: 100, stock: 10);
        $order = $this->createOrder($subject, 3);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Stock modification must be executed within an active database transaction.');

        (new OrderStockModifier($this->createEntityManager(false)))->decrement($order);
    }

    public function testDecrementLocksSubjectsInDeterministicOrder(): void
    {
        $subject2 = new StockableSubject(id: 2, title: 'B', price: 100, stock: 10);
        $subject1 = new StockableSubject(id: 1, title: 'A', price: 100, stock: 10);
        $subject3 = new StockableSubject(id: 3, title: 'C', price: 100, stock: 10);

        $order = new MyOrder();
        $order->addItem(new MyOrderItem($subject2, 1));
        $order->addItem(new MyOrderItem($subject3, 2));
        $order->addItem(new MyOrderItem($subject1, 3));

        $refreshed = [];
        $entityManager = $this->createEntityManager();
        $entityManager->expects(static::exactly(3))
            ->method('refresh')
            ->willReturnCallback(static function (object $entity, mixed $lockMode) use (&$refreshed): void {
                static::assertSame(LockMode::PESSIMISTIC_WRITE, $lockMode);
                $refreshed[] = $entity;
            })
        ;

        (new OrderStockModifier($entityManager))->decrement($order);

        static::assertSame([$subject1, $subject2, $subject3], $refreshed);
        static::assertSame(7, $subject1->availableStock());
        static::assertSame(9, $subject2->availableStock());
        static::assertSame(8, $subject3->availableStock());
    }

    private function createOrder(Subject $subject, ?int $quantity): MyOrder
    {
        $order = new MyOrder();
        $order->addItem(new MyOrderItem($subject, $quantity));

        return $order;
    }

    /**
     * @return EntityManagerInterface&MockObject
     */
    private function createEntityManager(bool $transactionActive = true): EntityManagerInterface
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('isTransactionActive')->willReturn($transactionActive);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);

        return $entityManager;
    }
}
