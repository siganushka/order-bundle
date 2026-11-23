<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Generator;

use Godruoyi\Snowflake\Snowflake;
use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\Generator\OrderNumberGenerator;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;

final class OrderNumberGeneratorTest extends TestCase
{
    public function testGenerate(): void
    {
        $snowflake = $this->createMock(Snowflake::class);
        $snowflake->expects(static::once())->method('id')->willReturn('123456789');

        $generator = new OrderNumberGenerator($snowflake);

        static::assertSame('123456789', $generator->generate(new MyOrder()));
    }

    public function testGenerateWithDefaultSnowflake(): void
    {
        $number = (new OrderNumberGenerator())->generate(new MyOrder());

        static::assertMatchesRegularExpression('/^\d+$/', $number);
    }
}
