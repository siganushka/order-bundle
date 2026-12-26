<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Repository;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Siganushka\GenericBundle\Repository\GenericEntityRepository;
use Siganushka\OrderBundle\Dto\OrderQueryDto;
use Siganushka\OrderBundle\Entity\AbstractOrder;

/**
 * @template T of AbstractOrder = AbstractOrder
 *
 * @extends GenericEntityRepository<T>
 */
class OrderRepository extends GenericEntityRepository
{
    /**
     * @return T|null
     */
    public function findOneByNumber(string $number): ?AbstractOrder
    {
        return $this->findOneBy(compact('number'));
    }

    /**
     * @return T|null
     */
    public function findOneByNumberWithLock(string $number): ?AbstractOrder
    {
        $qb = $this->createQueryBuilder('o')
            ->where('o.number = :number')
            ->setParameter('number', $number)
            ->setMaxResults(1)
        ;

        $query = $qb->getQuery();
        $query->setLockMode(LockMode::PESSIMISTIC_WRITE);

        /** @var T|null */
        $entity = $query->getOneOrNullResult();

        return $entity;
    }

    /**
     * @deprecated since 1.4, use createQueryBuilderWithQueryDto() instead.
     */
    public function createQueryBuilderFromDto(string $alias, OrderQueryDto $dto): QueryBuilder
    {
        return $this->createQueryBuilderWithQueryDto($alias, $dto);
    }

    #[\Override]
    public function prepareQuery(Query $query): Query
    {
        $query->setFetchMode($this->getClassName(), 'items', ClassMetadata::FETCH_EAGER);
        $query->setFetchMode($this->getClassName(), 'adjustments', ClassMetadata::FETCH_EAGER);

        return $query;
    }
}
