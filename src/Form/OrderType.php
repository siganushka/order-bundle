<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Form;

use Siganushka\OrderBundle\Entity\AbstractOrder;
use Siganushka\OrderBundle\Entity\AbstractOrderItem;
use Siganushka\OrderBundle\Model\LimitableInterface;
use Siganushka\OrderBundle\Repository\OrderRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Unique;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class OrderType extends AbstractType
{
    public function __construct(private readonly OrderRepository $repository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('note', TextareaType::class, [
                'label' => 'order.note',
                'constraints' => new Length(max: 100),
                'priority' => -10,
                'required' => false,
            ])
        ;

        $builder->addEventListener(FormEvents::PRE_SET_DATA, $this->onPreSetData(...));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => $this->repository->getClassName(),
        ]);
    }

    public function onPreSetData(FormEvent $event): void
    {
        $data = $event->getData();
        $persisted = $data instanceof AbstractOrder && null !== $data->getId();

        $constraints = [
            new Count(min: 1, minMessage: 'The order items should contain {{ limit }} elements or more.'),
            new Unique(normalizer: static fn (AbstractOrderItem $item) => $item->getSubject(), message: 'The order items cannot contain duplicates.'),
        ];

        if (!$persisted) {
            $constraints[] = new Callback($this->validateQuantity(...));
        }

        $form = $event->getForm();
        $form->add('items', CollectionType::class, [
            'label' => 'order.items',
            'entry_type' => OrderItemType::class,
            'entry_options' => ['label' => false],
            'disabled' => $persisted,
            'allow_add' => !$persisted,
            'allow_delete' => !$persisted,
            'error_bubbling' => false,
            'by_reference' => false,
            'constraints' => $constraints,
        ]);
    }

    /**
     * Aggregates the quantity of items sharing the same grouping key.
     *
     * @param iterable<int|string, AbstractOrderItem> $items
     */
    private function validateQuantity(iterable $items, ExecutionContextInterface $context): void
    {
        $groups = [];

        foreach ($items as $index => $item) {
            $subject = $item->getSubject();
            if (!$subject instanceof LimitableInterface) {
                continue;
            }

            $limit = $subject->getQuantityLimit();
            if (null === $key = $limit?->groupKey) {
                continue;
            }

            $groups[$key] ??= [
                'min' => $limit->min,
                'max' => $limit->max,
                'title' => (string) $item->getTitle(),
                'paths' => [],
                'total' => 0,
            ];

            $groups[$key]['total'] += (int) $item->getQuantity();
            $groups[$key]['paths'][] = \sprintf('[%s].quantity', $index);
        }

        foreach ($groups as $group) {
            if (\is_int($group['min']) && $group['min'] > $group['total']) {
                foreach ($group['paths'] as $path) {
                    $context->buildViolation('The total quantity of {{ subject }} should be greater than or equal to {{ min }}.')
                        ->setParameter('{{ subject }}', $group['title'])
                        ->setParameter('{{ min }}', (string) $group['min'])
                        ->atPath($path)
                        ->addViolation()
                    ;
                }
            }

            if (\is_int($group['max']) && $group['max'] < $group['total']) {
                foreach ($group['paths'] as $path) {
                    $context->buildViolation('The total quantity of {{ subject }} should be less than or equal to {{ max }}.')
                        ->setParameter('{{ subject }}', $group['title'])
                        ->setParameter('{{ max }}', (string) $group['max'])
                        ->atPath($path)
                        ->addViolation()
                    ;
                }
            }
        }
    }
}
