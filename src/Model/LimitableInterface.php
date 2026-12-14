<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Model;

/**
 * Interface for entities that accept quantity limits.
 *
 * Return a limit created with {@see QuantityLimit::perItem()} when it applies
 * to each order item individually, or {@see QuantityLimit::perGroup()} when it
 * applies to the aggregated quantity of multiple order items. Return null if
 * the subject is not limited.
 */
interface LimitableInterface
{
    public function getQuantityLimit(): ?QuantityLimit;
}
