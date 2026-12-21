<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\DependencyInjection;

use Doctrine\ORM\Events;
use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\DependencyInjection\SiganushkaOrderExtension;
use Siganushka\OrderBundle\Entity\AbstractOrder;
use Siganushka\OrderBundle\Entity\AbstractOrderAdjustment;
use Siganushka\OrderBundle\Entity\AbstractOrderItem;
use Siganushka\OrderBundle\Enum\OrderState;
use Siganushka\OrderBundle\EventListener\OrderCheckFreeListener;
use Siganushka\OrderBundle\EventListener\OrderExpireMessageListener;
use Siganushka\OrderBundle\EventListener\OrderNumberGenerateListener;
use Siganushka\OrderBundle\EventListener\OrderStockModifierListener;
use Siganushka\OrderBundle\Form\OrderItemType;
use Siganushka\OrderBundle\Form\Type\OrderItemSubjectType;
use Siganushka\OrderBundle\Generator\OrderNumberGenerator;
use Siganushka\OrderBundle\Generator\OrderNumberGeneratorInterface;
use Siganushka\OrderBundle\Message\OrderExpireMessage;
use Siganushka\OrderBundle\MessageHandler\OrderExpireMessageHandler;
use Siganushka\OrderBundle\Repository\OrderAdjustmentRepository;
use Siganushka\OrderBundle\Repository\OrderItemRepository;
use Siganushka\OrderBundle\Repository\OrderRepository;
use Siganushka\OrderBundle\Stock\OrderStockModifier;
use Siganushka\OrderBundle\Stock\OrderStockModifierInterface;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrderAdjustment;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrderItem;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class SiganushkaOrderExtensionTest extends TestCase
{
    public function testLoad(): void
    {
        $container = new ContainerBuilder();
        (new SiganushkaOrderExtension())->load([self::createConfig()], $container);

        static::assertSame(MyOrder::class, $container->getDefinition(OrderRepository::class)->getArgument('$entityClass'));
        static::assertSame(MyOrderItem::class, $container->getDefinition(OrderItemRepository::class)->getArgument('$entityClass'));
        static::assertSame(MyOrderAdjustment::class, $container->getDefinition(OrderAdjustmentRepository::class)->getArgument('$entityClass'));

        static::assertNull($container->getParameter('siganushka_order.order_expire_transport'));
        static::assertSame(3600, $container->getParameter('siganushka_order.order_expire_seconds'));

        static::assertSame(OrderNumberGenerator::class, (string) $container->getAlias(OrderNumberGeneratorInterface::class));
        static::assertSame(OrderStockModifier::class, (string) $container->getAlias(OrderStockModifierInterface::class));

        static::assertSame(OrderItemSubjectType::class, $container->getDefinition(OrderItemType::class)->getArgument('$subjectFormType'));

        static::assertSame([
            ['event' => Events::prePersist, 'entity' => MyOrder::class, 'priority' => 8],
        ], $container->getDefinition(OrderNumberGenerateListener::class)->getTag('doctrine.orm.entity_listener'));

        static::assertSame([
            ['event' => Events::prePersist, 'entity' => MyOrder::class, 'priority' => -8],
        ], $container->getDefinition(OrderCheckFreeListener::class)->getTag('doctrine.orm.entity_listener'));

        static::assertSame([
            ['event' => Events::prePersist, 'entity' => MyOrder::class, 'priority' => -256],
        ], $container->getDefinition(OrderStockModifierListener::class)->getTag('doctrine.orm.entity_listener'));

        static::assertFalse($container->hasDefinition(OrderExpireMessageListener::class));
        static::assertFalse($container->hasDefinition(OrderExpireMessageHandler::class));
    }

    public function testLoadWithExpireTransport(): void
    {
        $container = new ContainerBuilder();
        (new SiganushkaOrderExtension())->load([self::createConfig() + [
            'order_expire_transport' => 'async',
            'order_expire_seconds' => 60,
        ]], $container);

        static::assertSame('async', $container->getParameter('siganushka_order.order_expire_transport'));
        static::assertSame(60, $container->getParameter('siganushka_order.order_expire_seconds'));

        static::assertSame([
            ['event' => Events::postPersist, 'entity' => MyOrder::class, 'priority' => -256],
        ], $container->getDefinition(OrderExpireMessageListener::class)->getTag('doctrine.orm.entity_listener'));

        static::assertSame([
            ['event' => Events::postFlush],
            ['event' => Events::onClear],
        ], $container->getDefinition(OrderExpireMessageListener::class)->getTag('doctrine.event_listener'));

        static::assertTrue($container->hasDefinition(OrderExpireMessageHandler::class));
    }

    public function testPrepend(): void
    {
        $container = new ContainerBuilder();
        $container->prependExtensionConfig('siganushka_order', self::createConfig());

        (new SiganushkaOrderExtension())->prepend($container);

        $doctrineConfigs = $container->getExtensionConfig('doctrine');
        static::assertCount(1, $doctrineConfigs);

        $doctrineConfig = $doctrineConfigs[0] ?? null;
        static::assertIsArray($doctrineConfig);

        $orm = $doctrineConfig['orm'] ?? null;
        static::assertIsArray($orm);
        static::assertSame([
            AbstractOrder::class => MyOrder::class,
            AbstractOrderItem::class => MyOrderItem::class,
            AbstractOrderAdjustment::class => MyOrderAdjustment::class,
        ], $orm['resolve_target_entities']);

        $frameworkConfigs = $container->getExtensionConfig('framework');
        static::assertCount(1, $frameworkConfigs);

        $frameworkConfig = $frameworkConfigs[0] ?? null;
        static::assertIsArray($frameworkConfig);

        $workflows = $frameworkConfig['workflows'] ?? null;
        static::assertIsArray($workflows);

        $workflow = $workflows['order'] ?? null;
        static::assertIsArray($workflow);
        static::assertSame(AbstractOrder::class, $workflow['supports']);

        $markingStore = $workflow['marking_store'] ?? null;
        static::assertIsArray($markingStore);
        static::assertSame('method', $markingStore['type']);
        static::assertSame('state', $markingStore['property']);

        $transitions = $workflow['transitions'] ?? null;
        static::assertIsArray($transitions);
        static::assertCount(6, $transitions);

        $confirm = $transitions['confirm'] ?? null;
        static::assertIsArray($confirm);
        static::assertSame([OrderState::Pending], $confirm['from']);
        static::assertSame([OrderState::Processing], $confirm['to']);

        $cancel = $transitions['cancel'] ?? null;
        static::assertIsArray($cancel);
        static::assertSame([OrderState::Pending, OrderState::Processing], $cancel['from']);
        static::assertSame([OrderState::Cancelled], $cancel['to']);
    }

    public function testPrependWithoutConfig(): void
    {
        $container = new ContainerBuilder();

        (new SiganushkaOrderExtension())->prepend($container);

        static::assertSame([], $container->getExtensionConfig('doctrine'));
        static::assertCount(1, $container->getExtensionConfig('framework'));
    }

    public function testPrependWithExpireTransport(): void
    {
        $container = new ContainerBuilder();
        $container->prependExtensionConfig('siganushka_order', self::createConfig() + [
            'order_expire_transport' => 'async',
        ]);

        (new SiganushkaOrderExtension())->prepend($container);

        /** @var array<mixed> $frameworkConfigs */
        $frameworkConfigs = $container->getExtensionConfig('framework');
        static::assertCount(2, $frameworkConfigs);

        $messenger = null;
        foreach ($frameworkConfigs as $config) {
            if (\is_array($config) && isset($config['messenger'])) {
                $messenger = $config['messenger'];
            }
        }

        static::assertIsArray($messenger);

        $routing = $messenger['routing'] ?? null;
        static::assertIsArray($routing);
        static::assertSame('async', $routing[OrderExpireMessage::class]);
    }

    /**
     * @return array<string, string>
     */
    private static function createConfig(): array
    {
        return [
            'order_class' => MyOrder::class,
            'order_item_class' => MyOrderItem::class,
            'order_adjustment_class' => MyOrderAdjustment::class,
        ];
    }
}
