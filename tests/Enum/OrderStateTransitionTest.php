<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Enum;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\Enum\OrderState;
use Siganushka\OrderBundle\Enum\OrderStateTransition;

final class OrderStateTransitionTest extends TestCase
{
    #[DataProvider('transitionProvider')]
    public function testTransitions(OrderStateTransition $transition, array $froms, array $tos): void
    {
        static::assertSame($froms, $transition->froms());
        static::assertSame($tos, $transition->tos());
    }

    public static function transitionProvider(): iterable
    {
        yield [OrderStateTransition::Confirm, [OrderState::Pending], [OrderState::Processing]];
        yield [OrderStateTransition::Ship, [OrderState::Processing], [OrderState::Shipping]];
        yield [OrderStateTransition::Deliver, [OrderState::Shipping], [OrderState::Completed]];
        yield [OrderStateTransition::Cancel, [OrderState::Pending, OrderState::Processing], [OrderState::Cancelled]];
        yield [OrderStateTransition::Expire, [OrderState::Pending], [OrderState::Cancelled]];
        yield [OrderStateTransition::Refund, [OrderState::Processing], [OrderState::Cancelled]];
    }
}
