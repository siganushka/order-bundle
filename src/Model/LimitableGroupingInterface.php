<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Model;

/**
 * Interface for limitable entities whose limits apply to the aggregated
 * quantity of all subjects sharing the same grouping key.
 *
 * Per-item validation is skipped for these entities; limits are validated
 * once the whole collection is available (e.g. order submission).
 */
interface LimitableGroupingInterface extends LimitableInterface
{
    /**
     * Returns the key used to aggregate quantities for limit validation.
     *
     * @return int|string grouping key
     */
    public function getGroupingKey(): int|string;
}
