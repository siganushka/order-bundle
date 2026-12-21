<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Stock;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Siganushka\OrderBundle\Entity\AbstractOrder;
use Siganushka\OrderBundle\Exception\OutOfStockException;
use Siganushka\OrderBundle\Model\StockableInterface;

class OrderStockModifier implements OrderStockModifierInterface
{
    public const INCREMENT = 1;
    public const DECREMENT = 2;

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function increment(AbstractOrder $order): void
    {
        $this->modify($order, self::INCREMENT);
    }

    public function decrement(AbstractOrder $order): void
    {
        $this->modify($order, self::DECREMENT);
    }

    private function modify(AbstractOrder $order, int $action): void
    {
        $items = [];
        foreach ($order->getItems() as $item) {
            $subject = $item->getSubject();
            if ($subject instanceof StockableInterface) {
                $items[] = [$item, $subject];
            }
        }

        // Skip transaction check when the order has no stockable items.
        if ([] === $items) {
            return;
        }

        // Pessimistic row locks require an active transaction; fail fast rather than silently proceeding unlocked.
        if (!$this->entityManager->getConnection()->isTransactionActive()) {
            throw new \LogicException('Stock modification must be executed within an active database transaction.');
        }

        // Lock subjects in deterministic identifier order to prevent deadlocks across concurrent multi-item orders.
        usort($items, static fn (array $a, array $b): int => (string) $a[1]->getSubjectIdentifier() <=> (string) $b[1]->getSubjectIdentifier());

        foreach ($items as [$item, $subject]) {
            $this->entityManager->refresh($subject, LockMode::PESSIMISTIC_WRITE);

            $quantity = $item->getQuantity();
            $stock = $subject->availableStock();
            if (null === $quantity || null === $stock) {
                continue;
            }

            if (self::DECREMENT === $action && $quantity > $stock) {
                throw new OutOfStockException($subject, $quantity);
            }

            match ($action) {
                self::INCREMENT => $subject->incrementStock($quantity),
                self::DECREMENT => $subject->decrementStock($quantity),
                default => throw new \UnhandledMatchError('The argument "action" is invalid.'),
            };
        }
    }
}
