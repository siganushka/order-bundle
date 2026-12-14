<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Fixtures;

use Siganushka\OrderBundle\Model\LimitableGroupingInterface;

class LimitableGroupingSubject extends LimitableSubject implements LimitableGroupingInterface
{
    public function __construct(
        int $id,
        string $title,
        int $price,
        private readonly int|string $groupingKey,
        ?int $minQuantity = null,
        ?int $maxQuantity = null,
    ) {
        parent::__construct($id, $title, $price, $minQuantity, $maxQuantity);
    }

    public function getGroupingKey(): int|string
    {
        return $this->groupingKey;
    }
}
