<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Form\Type;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\ClassMetadataFactory;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Siganushka\GenericBundle\Repository\GenericEntityRepository;
use Siganushka\OrderBundle\Form\Type\OrderItemSubjectType;
use Siganushka\OrderBundle\Model\OrderItemSubjectInterface;
use Siganushka\OrderBundle\Tests\Fixtures\Subject;
use Siganushka\OrderBundle\Tests\Fixtures\TestEnabledSubject;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class OrderItemSubjectTypeTest extends TestCase
{
    public function testGetParent(): void
    {
        static::assertSame(EntityType::class, (new OrderItemSubjectType($this->createEntityManager(Subject::class)))->getParent());
    }

    public function testConfigureOptions(): void
    {
        $options = $this->configure(Subject::class);

        static::assertSame(Subject::class, $options['class']);
        static::assertTrue($options['choice_lazy']);
        static::assertIsCallable($options['query_builder']);
    }

    public function testQueryBuilderFiltersEnabledEntities(): void
    {
        $options = $this->configure(TestEnabledSubject::class);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects(static::once())
            ->method('andWhere')
            ->with('entity.enabled = :enabled')
            ->willReturnSelf()
        ;
        $queryBuilder->expects(static::once())
            ->method('setParameter')
            ->with('enabled', true)
            ->willReturnSelf()
        ;

        $repository = $this->createMock(GenericEntityRepository::class);
        $repository->expects(static::once())
            ->method('createQueryBuilderWithOrderBy')
            ->with('entity')
            ->willReturn($queryBuilder)
        ;

        $callback = $options['query_builder'];
        static::assertIsCallable($callback);
        static::assertSame($queryBuilder, $callback($repository));
    }

    public function testQueryBuilderWithoutEnabledEntities(): void
    {
        $options = $this->configure(Subject::class);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects(static::never())->method('andWhere');
        $queryBuilder->expects(static::never())->method('setParameter');

        $repository = $this->createMock(GenericEntityRepository::class);
        $repository->expects(static::once())
            ->method('createQueryBuilderWithOrderBy')
            ->with('entity')
            ->willReturn($queryBuilder)
        ;

        $callback = $options['query_builder'];
        static::assertIsCallable($callback);
        static::assertSame($queryBuilder, $callback($repository));
    }

    public function testQueryBuilderWithStandardEntityRepository(): void
    {
        $options = $this->configure(Subject::class);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects(static::never())->method('andWhere');
        $queryBuilder->expects(static::never())->method('setParameter');

        $repository = $this->createMock(EntityRepository::class);
        $repository->expects(static::once())
            ->method('createQueryBuilder')
            ->with('entity')
            ->willReturn($queryBuilder)
        ;

        $callback = $options['query_builder'];
        static::assertIsCallable($callback);
        static::assertSame($queryBuilder, $callback($repository));
    }

    /**
     * @param class-string $entityClass
     *
     * @return array<string, mixed>
     */
    private function configure(string $entityClass): array
    {
        $resolver = new OptionsResolver();
        (new OrderItemSubjectType($this->createEntityManager($entityClass)))->configureOptions($resolver);

        return $resolver->resolve();
    }

    /**
     * @param class-string $entityClass
     */
    private function createEntityManager(string $entityClass): EntityManagerInterface
    {
        $metadataFactory = $this->createMock(ClassMetadataFactory::class);
        $metadataFactory->method('getMetadataFor')
            ->with(OrderItemSubjectInterface::class)
            ->willReturn(new ClassMetadata($entityClass))
        ;

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getMetadataFactory')->willReturn($metadataFactory);

        return $entityManager;
    }
}
