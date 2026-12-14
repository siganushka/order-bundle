<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Fixtures;

use Siganushka\OrderBundle\Model\LimitableInterface;
use Siganushka\OrderBundle\Model\QuantityLimit;

class LimitableSubject extends Subject implements LimitableInterface
{
    public function __construct(
        int $id,
        string $title,
        int $price,
        private readonly ?QuantityLimit $limit = null,
    ) {
        parent::__construct($id, $title, $price);
    }

    public function getQuantityLimit(): ?QuantityLimit
    {
        return $this->limit;
    }
}
