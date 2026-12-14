<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Model;

/**
 * Interface for entities that require purchase quantity validation.
 *
 * Limits are validated per item by default. Implement
 * {@see LimitableGroupingInterface} to aggregate limits across
 * multiple subjects sharing the same grouping key.
 */
interface LimitableInterface
{
    /**
     * Returns the minimum required purchase quantity (minimum order limit).
     *
     * @return int|null the minimum quantity, or null if no minimum limit is set
     */
    public function getMinQuantity(): ?int;

    /**
     * Returns the maximum allowed purchase quantity (maximum order limit).
     *
     * @return int|null the maximum quantity, or null if no maximum limit is set
     */
    public function getMaxQuantity(): ?int;
}
