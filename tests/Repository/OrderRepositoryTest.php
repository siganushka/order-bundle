<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Repository;

use Doctrine\Common\Collections\Criteria;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Persisters\Entity\EntityPersister;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\UnitOfWork;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Siganushka\OrderBundle\Dto\OrderQueryDto;
use Siganushka\OrderBundle\Enum\OrderState;
use Siganushka\OrderBundle\Repository\OrderRepository;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;

final class OrderRepositoryTest extends TestCase
{
    public function testFindOneByNumber(): void
    {
        $order = (new MyOrder())->setNumber('ORD-1');

        $persister = $this->createMock(EntityPersister::class);
        $persister->expects(static::once())
            ->method('load')
            ->with(['number' => 'ORD-1'], null, null, [], null, 1, null)
            ->willReturn($order)
        ;

        $unitOfWork = $this->createMock(UnitOfWork::class);
        $unitOfWork->expects(static::once())
            ->method('getEntityPersister')
            ->with(MyOrder::class)
            ->willReturn($persister)
        ;

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);

        $repository = $this->createRepository($entityManager);

        static::assertSame($order, $repository->findOneByNumber('ORD-1'));
    }

    public function testFindOneByNumberWithLock(): void
    {
        $order = (new MyOrder())->setNumber('ORD-1');

        $query = $this->createMock(Query::class);
        $query->expects(static::once())
            ->method('setLockMode')
            ->with(LockMode::PESSIMISTIC_WRITE)
            ->willReturnSelf()
        ;
        $query->expects(static::once())
            ->method('getOneOrNullResult')
            ->willReturn($order)
        ;

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects(static::once())->method('select')->with('o')->willReturnSelf();
        $queryBuilder->expects(static::once())->method('from')->with(MyOrder::class, 'o', null)->willReturnSelf();
        $queryBuilder->expects(static::once())->method('where')->with('o.number = :number')->willReturnSelf();
        $queryBuilder->expects(static::once())->method('setParameter')->with('number', 'ORD-1')->willReturnSelf();
        $queryBuilder->expects(static::once())->method('setMaxResults')->with(1)->willReturnSelf();
        $queryBuilder->expects(static::once())->method('getQuery')->willReturn($query);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(static::once())->method('createQueryBuilder')->willReturn($queryBuilder);

        $repository = $this->createRepository($entityManager);

        static::assertSame($order, $repository->findOneByNumberWithLock('ORD-1'));
    }

    public function testCreateQueryBuilderFromDto(): void
    {
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects(static::once())->method('select')->with('o')->willReturnSelf();
        $queryBuilder->expects(static::once())->method('from')->with(MyOrder::class, 'o', null)->willReturnSelf();
        $queryBuilder->expects(static::once())->method('addOrderBy')->with('o.id', 'DESC')->willReturnSelf();
        $queryBuilder->expects(static::once())
            ->method('addCriteria')
            ->with(static::callback(static fn (Criteria $criteria): bool => null !== $criteria->getWhereExpression()))
            ->willReturnSelf()
        ;

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(static::once())->method('createQueryBuilder')->willReturn($queryBuilder);

        $repository = $this->createRepository($entityManager);
        $dto = new OrderQueryDto(number: 'ORD', state: OrderState::Pending);

        static::assertSame($queryBuilder, $repository->createQueryBuilderFromDto('o', $dto));
    }

    public function testPrepareQueryAppliesDefaultFetchModes(): void
    {
        $query = $this->createMock(Query::class);
        $fetchModes = [];
        $query->expects(static::exactly(2))
            ->method('setFetchMode')
            ->willReturnCallback(static function (string $class, string $field, int $fetchMode) use (&$fetchModes, $query): Query {
                $fetchModes[] = [$class, $field, $fetchMode];

                return $query;
            })
        ;

        $repository = $this->createRepository($this->createMock(EntityManagerInterface::class));

        static::assertSame($query, $repository->prepareQuery($query));
        static::assertSame([
            [MyOrder::class, 'items', ClassMetadata::FETCH_EAGER],
            [MyOrder::class, 'adjustments', ClassMetadata::FETCH_EAGER],
        ], $fetchModes);
    }

    /**
     * @param EntityManagerInterface&MockObject $entityManager
     *
     * @return OrderRepository<MyOrder>
     */
    private function createRepository(EntityManagerInterface $entityManager): OrderRepository
    {
        $metadata = new ClassMetadata(MyOrder::class);
        $metadata->setIdentifier(['id']);

        $entityManager->method('getClassMetadata')->with(MyOrder::class)->willReturn($metadata);

        $registry = $this->createMock(ManagerRegistry::class);
        $registry->method('getManagerForClass')->with(MyOrder::class)->willReturn($entityManager);

        /** @var OrderRepository<MyOrder> $repository */
        $repository = new OrderRepository($registry, MyOrder::class);

        return $repository;
    }
}
