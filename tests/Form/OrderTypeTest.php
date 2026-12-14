<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Form;

use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\MockObject\MockObject;
use Siganushka\OrderBundle\Form\OrderItemType;
use Siganushka\OrderBundle\Form\OrderType;
use Siganushka\OrderBundle\Model\QuantityLimit;
use Siganushka\OrderBundle\Repository\OrderItemRepository;
use Siganushka\OrderBundle\Repository\OrderRepository;
use Siganushka\OrderBundle\Tests\Fixtures\LimitableSubject;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrderItem;
use Siganushka\OrderBundle\Tests\Fixtures\TestSubjectType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Constraints\Callback;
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
        static::assertCount(3, $constraints);
        static::assertInstanceOf(Count::class, $constraints[0]);
        static::assertSame(1, $constraints[0]->min);
        static::assertInstanceOf(Unique::class, $constraints[1]);
        static::assertInstanceOf(Callback::class, $constraints[2]);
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

    public function testValidationAggregatesQuantityForGroupedSubjects(): void
    {
        $order = new MyOrder();
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 1, title: 'foo', price: 100, limit: QuantityLimit::perGroup(10, 5, 10)), 2));
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 2, title: 'foo', price: 100, limit: QuantityLimit::perGroup(10, 5, 10)), 3));

        static::assertTrue($this->submitQuantities($order, [2, 3])->isValid());
    }

    public function testValidationAllowsGroupedQuantityAtMax(): void
    {
        $order = new MyOrder();
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 1, title: 'foo', price: 100, limit: QuantityLimit::perGroup(10, 5, 10)), 5));
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 2, title: 'foo', price: 100, limit: QuantityLimit::perGroup(10, 5, 10)), 5));

        static::assertTrue($this->submitQuantities($order, [5, 5])->isValid());
    }

    public function testValidationFailsWhenGroupedQuantityBelowMin(): void
    {
        $order = new MyOrder();
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 7, title: 'foo', price: 100, limit: QuantityLimit::perGroup(3, 5, 10)), 1));
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 8, title: 'foo', price: 100, limit: QuantityLimit::perGroup(3, 5, 10)), 2));

        $form = $this->submitQuantities($order, [1, 2]);

        $message = 'The total quantity of foo should be greater than or equal to 5.';

        static::assertFalse($form->isValid());
        static::assertSame([$message], $this->getErrorMessages($form, '0'));
        static::assertSame([$message], $this->getErrorMessages($form, '1'));
    }

    public function testValidationFailsWhenGroupedQuantityExceedsMax(): void
    {
        $order = new MyOrder();
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 1, title: 'foo', price: 100, limit: QuantityLimit::perGroup(10, 5, 10)), 6));
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 2, title: 'foo', price: 100, limit: QuantityLimit::perGroup(10, 5, 10)), 5));

        $form = $this->submitQuantities($order, [6, 5]);

        $message = 'The total quantity of foo should be less than or equal to 10.';

        static::assertFalse($form->isValid());
        static::assertSame([$message], $this->getErrorMessages($form, '0'));
        static::assertSame([$message], $this->getErrorMessages($form, '1'));
    }

    public function testValidationSkipsGroupedQuantityForPersistedOrder(): void
    {
        $order = $this->createMock(MyOrder::class);
        $order->method('getId')->willReturn(1);
        $order->method('getNote')->willReturn(null);
        $order->method('getItems')->willReturn(new ArrayCollection([
            new MyOrderItem(new LimitableSubject(id: 1, title: 'foo', price: 100, limit: QuantityLimit::perGroup(10, 5)), 1),
        ]));

        $form = $this->factory->create(OrderType::class, $order);
        $form->submit(['items' => [['quantity' => 1]], 'note' => null]);

        static::assertTrue($form->isValid());
    }

    public function testValidationFailsOnlyForGroupBelowMin(): void
    {
        $order = new MyOrder();
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 1, title: 'foo', price: 100, limit: QuantityLimit::perGroup(10, 5)), 1));
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 2, title: 'foo', price: 100, limit: QuantityLimit::perGroup(10, 5)), 2));
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 3, title: 'bar', price: 100, limit: QuantityLimit::perGroup(20, 5)), 3));
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 4, title: 'bar', price: 100, limit: QuantityLimit::perGroup(20, 5)), 3));

        $form = $this->submitQuantities($order, [1, 2, 3, 3]);

        $message = 'The total quantity of foo should be greater than or equal to 5.';

        static::assertFalse($form->isValid());
        static::assertSame([$message], $this->getErrorMessages($form, '0'));
        static::assertSame([$message], $this->getErrorMessages($form, '1'));
        static::assertSame([], $this->getErrorMessages($form, '2'));
        static::assertSame([], $this->getErrorMessages($form, '3'));
    }

    public function testValidationAppliesPerItemLimits(): void
    {
        $order = new MyOrder();
        $order->addItem(new MyOrderItem(new LimitableSubject(id: 1, title: 'foo', price: 100, limit: QuantityLimit::perItem(5)), 2));

        $form = $this->submitQuantities($order, [2]);

        static::assertFalse($form->isValid());
        static::assertSame(
            ['This value should be greater than or equal to 5.'],
            $this->getErrorMessages($form, '0')
        );
    }

    /**
     * @param list<int> $quantities
     */
    private function submitQuantities(MyOrder $order, array $quantities): FormInterface
    {
        $form = $this->factory->create(OrderType::class, $order);
        $form->submit([
            'items' => array_map(static fn (int $quantity) => ['quantity' => $quantity], $quantities),
        ], false);

        return $form;
    }

    /**
     * @return list<string>
     */
    private function getErrorMessages(FormInterface $form, string $row): array
    {
        return array_values(array_map(
            static fn (FormError $error) => $error->getMessage(),
            iterator_to_array($form->get('items')->get($row)->get('quantity')->getErrors())
        ));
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
