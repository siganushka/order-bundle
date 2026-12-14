<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Model;

/**
 * Quantity limit of an order item subject.
 *
 * A limit created with {@see self::perItem()} applies to each order item
 * individually; a limit created with {@see self::perGroup()} applies to the
 * aggregated quantity of all order items sharing the same group key.
 */
final class QuantityLimit
{
    private function __construct(
        public readonly ?int $min,
        public readonly ?int $max,
        public readonly int|string|null $groupKey,
    ) {
    }

    /**
     * Creates a limit applied to each order item individually.
     *
     * @param int|null $min the minimum quantity, or null if no minimum limit is set
     * @param int|null $max the maximum quantity, or null if no maximum limit is set
     */
    public static function perItem(?int $min = null, ?int $max = null): self
    {
        return new self($min, $max, null);
    }

    /**
     * Creates a limit applied to the aggregated quantity of a group of order items.
     *
     * @param int|string $groupKey the key identifying the group of order items
     * @param int|null   $min      the minimum quantity, or null if no minimum limit is set
     * @param int|null   $max      the maximum quantity, or null if no maximum limit is set
     */
    public static function perGroup(int|string $groupKey, ?int $min = null, ?int $max = null): self
    {
        return new self($min, $max, $groupKey);
    }
}
