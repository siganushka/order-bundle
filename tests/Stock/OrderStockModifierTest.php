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
            static::assertSame('Resource #1 Out of Stock.', $exception->getMessage());
            static::assertSame($subject, $exception->getSubject());
            static::assertSame(3, $exception->getQuantity());
        }
    }

    public function testDecrementSkipsNonStockableSubject(): void
    {
        $order = $this->createOrder(new Subject(id: 1, title: 'foo', price: 100), 3);

        (new OrderStockModifier($this->createEntityManager()))->decrement($order);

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

        $entityManager = $this->createEntityManager(true);
        $entityManager->expects(static::once())
            ->method('refresh')
            ->with($subject, LockMode::PESSIMISTIC_WRITE)
        ;

        (new OrderStockModifier($entityManager))->decrement($order);

        static::assertSame(7, $subject->availableStock());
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
    private function createEntityManager(bool $transactionActive = false): EntityManagerInterface
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('isTransactionActive')->willReturn($transactionActive);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);

        return $entityManager;
    }
}
