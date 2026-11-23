<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Enum;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\Enum\OrderState;
use Symfony\Contracts\Translation\TranslatorInterface;

final class OrderStateTest extends TestCase
{
    #[DataProvider('themeProvider')]
    public function testTheme(OrderState $state, string $theme): void
    {
        static::assertSame($theme, $state->theme());
    }

    public function testTrans(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->expects(static::once())
            ->method('trans')
            ->with('order.state.pending', [], null, 'en')
            ->willReturn('Pending')
        ;

        static::assertSame('Pending', OrderState::Pending->trans($translator, 'en'));
    }

    public static function themeProvider(): iterable
    {
        yield [OrderState::Pending, 'primary'];
        yield [OrderState::Processing, 'warning'];
        yield [OrderState::Shipping, 'info'];
        yield [OrderState::Completed, 'success'];
        yield [OrderState::Cancelled, 'secondary'];
    }
}
