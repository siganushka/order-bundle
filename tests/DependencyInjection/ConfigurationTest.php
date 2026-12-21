<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\DependencyInjection\Configuration;
use Siganushka\OrderBundle\Entity\AbstractOrder;
use Siganushka\OrderBundle\Generator\OrderNumberGenerator;
use Siganushka\OrderBundle\Generator\OrderNumberGeneratorInterface;
use Siganushka\OrderBundle\Stock\OrderStockModifier;
use Siganushka\OrderBundle\Stock\OrderStockModifierInterface;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrderAdjustment;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrderItem;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormTypeInterface;

final class ConfigurationTest extends TestCase
{
    private Processor $processor;

    protected function setUp(): void
    {
        $this->processor = new Processor();
    }

    public function testDefaultConfig(): void
    {
        $config = $this->processor->processConfiguration(new Configuration(), [[
            'order_class' => MyOrder::class,
            'order_item_class' => MyOrderItem::class,
            'order_adjustment_class' => MyOrderAdjustment::class,
        ]]);

        static::assertSame(MyOrder::class, $config['order_class']);
        static::assertSame(MyOrderItem::class, $config['order_item_class']);
        static::assertSame(MyOrderAdjustment::class, $config['order_adjustment_class']);
        static::assertSame(OrderNumberGenerator::class, $config['order_number_generator']);
        static::assertSame(OrderStockModifier::class, $config['order_stock_modifier']);
        static::assertNull($config['order_expire_transport']);
        static::assertSame(3600, $config['order_expire_seconds']);
    }

    public function testCustomConfig(): void
    {
        $config = $this->processor->processConfiguration(new Configuration(), [[
            'order_class' => MyOrder::class,
            'order_item_class' => MyOrderItem::class,
            'order_adjustment_class' => MyOrderAdjustment::class,
            'order_item_subject_type' => TextType::class,
            'order_expire_transport' => 'async',
            'order_expire_seconds' => 60,
        ]]);

        static::assertSame(TextType::class, $config['order_item_subject_type']);
        static::assertSame('async', $config['order_expire_transport']);
        static::assertSame(60, $config['order_expire_seconds']);
    }

    public function testOrderClassRequired(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('The child config "order_class" under "siganushka_order" must be configured.');

        $this->processor->processConfiguration(new Configuration(), [[]]);
    }

    public function testOrderClassInvalid(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(\sprintf('The value must be instanceof %s, "stdClass" given.', AbstractOrder::class));

        $this->processor->processConfiguration(new Configuration(), [[
            'order_class' => \stdClass::class,
        ]]);
    }

    public function testOrderNumberGeneratorInvalid(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(\sprintf('The value must be instanceof %s, "stdClass" given.', OrderNumberGeneratorInterface::class));

        $this->processor->processConfiguration(new Configuration(), [[
            'order_class' => MyOrder::class,
            'order_item_class' => MyOrderItem::class,
            'order_adjustment_class' => MyOrderAdjustment::class,
            'order_number_generator' => \stdClass::class,
        ]]);
    }

    public function testOrderStockModifierInvalid(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(\sprintf('The value must be instanceof %s, "stdClass" given.', OrderStockModifierInterface::class));

        $this->processor->processConfiguration(new Configuration(), [[
            'order_class' => MyOrder::class,
            'order_item_class' => MyOrderItem::class,
            'order_adjustment_class' => MyOrderAdjustment::class,
            'order_stock_modifier' => \stdClass::class,
        ]]);
    }

    public function testOrderItemSubjectTypeInvalid(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(\sprintf('The value must be instanceof %s, "stdClass" given.', FormTypeInterface::class));

        $this->processor->processConfiguration(new Configuration(), [[
            'order_class' => MyOrder::class,
            'order_item_class' => MyOrderItem::class,
            'order_adjustment_class' => MyOrderAdjustment::class,
            'order_item_subject_type' => \stdClass::class,
        ]]);
    }

    public function testOrderItemSubjectTypeEmpty(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('cannot contain an empty value');

        $this->processor->processConfiguration(new Configuration(), [[
            'order_class' => MyOrder::class,
            'order_item_class' => MyOrderItem::class,
            'order_adjustment_class' => MyOrderAdjustment::class,
            'order_item_subject_type' => '',
        ]]);
    }

    public function testOrderExpireSecondsInvalid(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('The value must be greater than 0, 0 given.');

        $this->processor->processConfiguration(new Configuration(), [[
            'order_class' => MyOrder::class,
            'order_item_class' => MyOrderItem::class,
            'order_adjustment_class' => MyOrderAdjustment::class,
            'order_expire_seconds' => 0,
        ]]);
    }
}
