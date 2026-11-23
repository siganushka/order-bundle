<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Form;

use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\MockObject\MockObject;
use Siganushka\OrderBundle\Form\OrderItemType;
use Siganushka\OrderBundle\Form\OrderType;
use Siganushka\OrderBundle\Repository\OrderItemRepository;
use Siganushka\OrderBundle\Repository\OrderRepository;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrderItem;
use Siganushka\OrderBundle\Tests\Fixtures\TestSubjectType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Unique;
use Symfony\Component\Validator\Validation;

final class OrderTypeTest extends TypeTestCase
{
    /**
     * @var OrderRepository&MockObject
     */
    private OrderRepository $repository;

    /**
     * @var OrderItemRepository&MockObject
     */
    private OrderItemRepository $itemRepository;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(OrderRepository::class);
        $this->repository->method('getClassName')->willReturn(MyOrder::class);

        $this->itemRepository = $this->createMock(OrderItemRepository::class);
        $this->itemRepository->method('getClassName')->willReturn(MyOrderItem::class);

        parent::setUp();
    }

    public function testDefaultOptions(): void
    {
        $form = $this->factory->create(OrderType::class);

        static::assertSame(MyOrder::class, $form->getConfig()->getOption('data_class'));

        $note = $form->get('note');
        static::assertInstanceOf(TextareaType::class, $note->getConfig()->getType()->getInnerType());
        static::assertSame('order.note', $note->getConfig()->getOption('label'));
        static::assertFalse($note->getConfig()->getOption('required'));

        $noteConstraints = $note->getConfig()->getOption('constraints');
        static::assertIsArray($noteConstraints);
        static::assertInstanceOf(Length::class, $noteConstraints[0]);
        static::assertSame(100, $noteConstraints[0]->max);
    }

    public function testItemsForNewOrder(): void
    {
        $form = $this->factory->create(OrderType::class);

        static::assertTrue($form->has('items'));

        $items = $form->get('items')->getConfig();
        static::assertSame('order.items', $items->getOption('label'));
        static::assertSame(OrderItemType::class, $items->getOption('entry_type'));
        static::assertFalse($items->getOption('disabled'));
        static::assertTrue($items->getOption('allow_add'));
        static::assertTrue($items->getOption('allow_delete'));
        static::assertFalse($items->getOption('error_bubbling'));
        static::assertFalse($items->getOption('by_reference'));

        $constraints = $items->getOption('constraints');
        static::assertIsArray($constraints);
        static::assertCount(2, $constraints);
        static::assertInstanceOf(Count::class, $constraints[0]);
        static::assertSame(1, $constraints[0]->min);
        static::assertInstanceOf(Unique::class, $constraints[1]);
    }

    public function testItemsDisabledForPersistedOrder(): void
    {
        $order = $this->createMock(MyOrder::class);
        $order->method('getId')->willReturn(1);
        $order->method('getNote')->willReturn(null);
        $order->method('getItems')->willReturn(new ArrayCollection());

        $form = $this->factory->create(OrderType::class, $order);

        $items = $form->get('items')->getConfig();
        static::assertTrue($items->getOption('disabled'));
        static::assertFalse($items->getOption('allow_add'));
        static::assertFalse($items->getOption('allow_delete'));
    }

    protected function getExtensions(): array
    {
        return [
            new ValidatorExtension(Validation::createValidator()),
        ];
    }

    protected function getTypes(): array
    {
        return [
            new OrderType($this->repository),
            new OrderItemType($this->itemRepository, TestSubjectType::class),
            new TestSubjectType(),
        ];
    }
}
