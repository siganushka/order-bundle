<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Form;

use PHPUnit\Framework\MockObject\MockObject;
use Siganushka\OrderBundle\Form\OrderItemType;
use Siganushka\OrderBundle\Repository\OrderItemRepository;
use Siganushka\OrderBundle\Tests\Fixtures\LimitableGroupingSubject;
use Siganushka\OrderBundle\Tests\Fixtures\LimitableSubject;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrderItem;
use Siganushka\OrderBundle\Tests\Fixtures\StockableSubject;
use Siganushka\OrderBundle\Tests\Fixtures\Subject;
use Siganushka\OrderBundle\Tests\Fixtures\TestSubjectType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Validation;

final class OrderItemTypeTest extends TypeTestCase
{
    /**
     * @var OrderItemRepository&MockObject
     */
    private OrderItemRepository $repository;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(OrderItemRepository::class);
        $this->repository->method('getClassName')->willReturn(MyOrderItem::class);

        parent::setUp();
    }

    public function testDefaultOptions(): void
    {
        $form = $this->factory->create(OrderItemType::class);

        static::assertSame(MyOrderItem::class, $form->getConfig()->getOption('data_class'));

        $constraints = $form->getConfig()->getOption('constraints');
        static::assertIsArray($constraints);
        static::assertCount(1, $constraints);
        static::assertInstanceOf(Callback::class, $constraints[0]);
    }

    public function testBuildForm(): void
    {
        $form = $this->factory->create(OrderItemType::class);

        static::assertTrue($form->has('subject'));
        static::assertTrue($form->has('quantity'));

        $subject = $form->get('subject');
        static::assertInstanceOf(TestSubjectType::class, $subject->getConfig()->getType()->getInnerType());
        static::assertSame('order_item.subject', $subject->getConfig()->getOption('label'));

        $subjectConstraints = $subject->getConfig()->getOption('constraints');
        static::assertIsArray($subjectConstraints);
        static::assertInstanceOf(NotBlank::class, $subjectConstraints[0]);

        $quantity = $form->get('quantity');
        static::assertInstanceOf(IntegerType::class, $quantity->getConfig()->getType()->getInnerType());
        static::assertSame('order_item.quantity', $quantity->getConfig()->getOption('label'));
        static::assertSame([], $quantity->getConfig()->getOption('row_attr'));

        $constraints = $quantity->getConfig()->getOption('constraints');
        static::assertIsArray($constraints);
        static::assertCount(2, $constraints);
        static::assertInstanceOf(NotBlank::class, $constraints[0]);
        static::assertInstanceOf(GreaterThan::class, $constraints[1]);
        static::assertSame(0, $constraints[1]->value);
    }

    public function testBuildFormWithoutLabel(): void
    {
        $form = $this->factory->create(OrderItemType::class, null, ['label' => false]);

        static::assertNull($form->get('subject')->getConfig()->getOption('label'));
        static::assertSame(['class' => 'w-25'], $form->get('quantity')->getConfig()->getOption('row_attr'));
    }

    public function testValidationOutOfStock(): void
    {
        $form = $this->submit(new StockableSubject(id: 1, title: 'foo', price: 100, stock: 5), 10);

        static::assertFalse($form->isValid());
        static::assertContains('Out of Stock.', $this->getErrorMessages($form, 'quantity'));
    }

    public function testValidationMinQuantity(): void
    {
        $subject = new LimitableSubject(id: 1, title: 'foo', price: 100, minQuantity: 5, maxQuantity: 10);

        $form = $this->submit($subject, 2);

        static::assertFalse($form->isValid());
        static::assertContains(
            'This value should be greater than or equal to 5.',
            $this->getErrorMessages($form, 'quantity')
        );
    }

    public function testValidationMaxQuantity(): void
    {
        $subject = new LimitableSubject(id: 1, title: 'foo', price: 100, minQuantity: 5, maxQuantity: 10);

        $form = $this->submit($subject, 20);

        static::assertFalse($form->isValid());
        static::assertContains(
            'This value should be less than or equal to 10.',
            $this->getErrorMessages($form, 'quantity')
        );
    }

    public function testValidationWithValidQuantity(): void
    {
        $subject = new LimitableSubject(id: 1, title: 'foo', price: 100, minQuantity: 1, maxQuantity: 10);

        static::assertTrue($this->submit($subject, 5)->isValid());
    }

    public function testValidationSkipsNonLimitables(): void
    {
        static::assertTrue($this->submit(new Subject(id: 1, title: 'foo', price: 100), 100)->isValid());
    }

    public function testValidationSkipsGroupingLimitables(): void
    {
        $subject = new LimitableGroupingSubject(id: 1, title: 'foo', price: 100, groupingKey: 10, minQuantity: 5, maxQuantity: 10);

        static::assertTrue($this->submit($subject, 2)->isValid());
    }

    public function testValidationWithQuantityWithinLimits(): void
    {
        $subject = new LimitableSubject(id: 1, title: 'foo', price: 100, minQuantity: 1, maxQuantity: 10);

        static::assertTrue($this->submit($subject, 5)->isValid());
    }

    private function submit(Subject $subject, int $quantity): FormInterface
    {
        $form = $this->factory->create(OrderItemType::class, new MyOrderItem($subject, $quantity));
        $form->submit(['quantity' => $quantity], false);

        return $form;
    }

    /**
     * @return list<string>
     */
    private function getErrorMessages(FormInterface $form, string $field): array
    {
        return array_values(array_map(
            static fn (FormError $error) => $error->getMessage(),
            iterator_to_array($form->get($field)->getErrors())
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
            new OrderItemType($this->repository, TestSubjectType::class),
            new TestSubjectType(),
        ];
    }
}
