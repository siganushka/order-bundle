<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Fixtures;

use Siganushka\OrderBundle\Model\LimitableInterface;

class LimitableSubject extends Subject implements LimitableInterface
{
    public function __construct(
        int $id,
        string $title,
        int $price,
        private readonly ?int $minQuantity = null,
        private readonly ?int $maxQuantity = null,
    ) {
        parent::__construct($id, $title, $price);
    }

    public function getMinQuantity(): ?int
    {
        return $this->minQuantity;
    }

    public function getMaxQuantity(): ?int
    {
        return $this->maxQuantity;
    }
}
