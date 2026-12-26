<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Tests\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Knp\Component\Pager\Pagination\PaginationInterface;
use Knp\Component\Pager\PaginatorInterface;
use PHPUnit\Framework\TestCase;
use Siganushka\GenericBundle\Dto\PageQueryDto;
use Siganushka\OrderBundle\Controller\OrderController;
use Siganushka\OrderBundle\Dto\OrderQueryDto;
use Siganushka\OrderBundle\Exception\OutOfStockException;
use Siganushka\OrderBundle\Form\OrderType;
use Siganushka\OrderBundle\Repository\OrderRepository;
use Siganushka\OrderBundle\Tests\Fixtures\MyOrder;
use Siganushka\OrderBundle\Tests\Fixtures\StockableSubject;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class OrderControllerTest extends TestCase
{
    public function testGetCollection(): void
    {
        $dto = new OrderQueryDto(number: 'ORD-1');
        $page = new PageQueryDto(page: 2, size: 15);
        $query = $this->createMock(Query::class);
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $pagination = $this->createMock(PaginationInterface::class);

        $repository = $this->createMock(OrderRepository::class);
        $repository->expects(static::once())
            ->method('createQueryBuilderWithQueryDto')
            ->with('o', $dto)
            ->willReturn($queryBuilder)
        ;
        $repository->expects(static::once())
            ->method('prepareQuery')
            ->with($query)
            ->willReturn($query)
        ;

        $queryBuilder->expects(static::once())->method('getQuery')->willReturn($query);

        $paginator = $this->createMock(PaginatorInterface::class);
        $paginator->expects(static::once())
            ->method('paginate')
            ->with($query, 2, 15)
            ->willReturn($pagination)
        ;

        $serialized = [];
        $controller = $this->createController($repository, serializer: $this->createSerializer($serialized, '{"items":[]}'));
        $response = $controller->getCollection($paginator, $page, $dto);

        static::assertSame(Response::HTTP_OK, $response->getStatusCode());
        static::assertSame('{"items":[]}', $response->getContent());
        static::assertCount(1, $serialized);
        static::assertSame($pagination, $serialized[0]['data']);
        static::assertSame(['order.collection'], $serialized[0]['context']['groups'] ?? null);
    }

    public function testPostCollection(): void
    {
        $order = (new MyOrder())->setNumber('ORD-1');

        $repository = $this->createMock(OrderRepository::class);
        $repository->expects(static::once())->method('createNew')->willReturn($order);

        $form = $this->createMock(FormInterface::class);
        $form->expects(static::once())->method('submit')->with(['note' => 'hello']);
        $form->expects(static::once())->method('isValid')->willReturn(true);

        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->expects(static::once())
            ->method('create')
            ->with(OrderType::class, $order)
            ->willReturn($form)
        ;

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(static::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $func) => $func($entityManager))
        ;
        $entityManager->expects(static::once())->method('persist')->with($order);

        $request = Request::create('/orders', 'POST', content: '{"note":"hello"}');
        $request->headers->set('Content-Type', 'application/json');

        $serialized = [];
        $controller = $this->createController($repository, $formFactory, $this->createSerializer($serialized, '{"number":"ORD-1"}'));
        $response = $controller->postCollection($request, $entityManager);

        static::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        static::assertSame('{"number":"ORD-1"}', $response->getContent());
        static::assertCount(1, $serialized);
        static::assertSame($order, $serialized[0]['data']);
        static::assertSame(['order.item'], $serialized[0]['context']['groups'] ?? null);
    }

    public function testPostCollectionInvalidForm(): void
    {
        $order = new MyOrder();

        $repository = $this->createMock(OrderRepository::class);
        $repository->method('createNew')->willReturn($order);

        $form = $this->createMock(FormInterface::class);
        $form->expects(static::once())->method('submit');
        $form->expects(static::once())->method('isValid')->willReturn(false);

        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(static::never())->method('wrapInTransaction');

        $request = Request::create('/orders', 'POST', content: '{}');
        $request->headers->set('Content-Type', 'application/json');

        $serialized = [];
        $controller = $this->createController($repository, $formFactory, $this->createSerializer($serialized, '{"errors":{}}'));
        $response = $controller->postCollection($request, $entityManager);

        static::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        static::assertCount(1, $serialized);
        static::assertSame($form, $serialized[0]['data']);
    }

    public function testPostCollectionThrowsConflictOnOutOfStock(): void
    {
        $order = new MyOrder();
        $outOfStock = new OutOfStockException(new StockableSubject(id: 1, title: 'foo', price: 100, stock: 0), 2);

        $repository = $this->createMock(OrderRepository::class);
        $repository->method('createNew')->willReturn($order);

        $form = $this->createMock(FormInterface::class);
        $form->method('isValid')->willReturn(true);

        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(static::once())
            ->method('wrapInTransaction')
            ->willThrowException($outOfStock)
        ;

        $request = Request::create('/orders', 'POST', content: '{}');
        $request->headers->set('Content-Type', 'application/json');

        $controller = $this->createController($repository, $formFactory);

        try {
            $controller->postCollection($request, $entityManager);
            static::fail('A ConflictHttpException was expected.');
        } catch (ConflictHttpException $exception) {
            static::assertSame($outOfStock->getMessage(), $exception->getMessage());
            static::assertSame($outOfStock, $exception->getPrevious());
        }
    }

    public function testGetItem(): void
    {
        $order = (new MyOrder())->setNumber('ORD-1');

        $repository = $this->createMock(OrderRepository::class);
        $repository->expects(static::once())
            ->method('findOneByNumber')
            ->with('ORD-1')
            ->willReturn($order)
        ;

        $serialized = [];
        $controller = $this->createController($repository, serializer: $this->createSerializer($serialized, '{"number":"ORD-1"}'));
        $response = $controller->getItem('ORD-1');

        static::assertSame(Response::HTTP_OK, $response->getStatusCode());
        static::assertSame('{"number":"ORD-1"}', $response->getContent());
        static::assertCount(1, $serialized);
        static::assertSame($order, $serialized[0]['data']);
        static::assertSame(['order.item'], $serialized[0]['context']['groups'] ?? null);
    }

    public function testGetItemNotFound(): void
    {
        $repository = $this->createMock(OrderRepository::class);
        $repository->expects(static::once())->method('findOneByNumber')->with('ORD-404')->willReturn(null);

        $this->expectException(NotFoundHttpException::class);

        $this->createController($repository)->getItem('ORD-404');
    }

    public function testPutItemWithPutAndPatch(): void
    {
        $order = (new MyOrder())->setNumber('ORD-1');

        $repository = $this->createMock(OrderRepository::class);
        $repository->expects(static::exactly(2))
            ->method('findOneByNumber')
            ->with('ORD-1')
            ->willReturn($order)
        ;

        $form = $this->createMock(FormInterface::class);
        $submitCalls = [];
        $form->expects(static::exactly(2))
            ->method('submit')
            ->willReturnCallback(static function (mixed $submittedData, bool $clearMissing) use (&$submitCalls, $form): FormInterface {
                $submitCalls[] = [$submittedData, $clearMissing];

                return $form;
            })
        ;
        $form->method('isValid')->willReturn(true);

        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->method('create')->with(OrderType::class, $order)->willReturn($form);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(static::exactly(2))->method('wrapInTransaction');

        $serialized = [];
        $controller = $this->createController($repository, $formFactory, $this->createSerializer($serialized, '{"number":"ORD-1"}'));

        $putRequest = Request::create('/orders/ORD-1', 'PUT', content: '{"note":"put"}');
        $putRequest->headers->set('Content-Type', 'application/json');
        static::assertSame(Response::HTTP_OK, $controller->putItem($putRequest, $entityManager, 'ORD-1')->getStatusCode());

        $patchRequest = Request::create('/orders/ORD-1', 'PATCH', content: '{"note":"patch"}');
        $patchRequest->headers->set('Content-Type', 'application/json');
        static::assertSame(Response::HTTP_OK, $controller->putItem($patchRequest, $entityManager, 'ORD-1')->getStatusCode());

        static::assertSame([
            [['note' => 'put'], true],
            [['note' => 'patch'], false],
        ], $submitCalls);
        static::assertCount(2, $serialized);
    }

    public function testPutItemInvalidForm(): void
    {
        $order = (new MyOrder())->setNumber('ORD-1');

        $repository = $this->createMock(OrderRepository::class);
        $repository->method('findOneByNumber')->willReturn($order);

        $form = $this->createMock(FormInterface::class);
        $form->method('isValid')->willReturn(false);

        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(static::never())->method('wrapInTransaction');

        $request = Request::create('/orders/ORD-1', 'PATCH', content: '{}');
        $request->headers->set('Content-Type', 'application/json');

        $serialized = [];
        $response = $this->createController($repository, $formFactory, $this->createSerializer($serialized, '{"errors":{}}'))->putItem($request, $entityManager, 'ORD-1');

        static::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        static::assertCount(1, $serialized);
        static::assertSame($form, $serialized[0]['data']);
    }

    public function testPutItemNotFound(): void
    {
        $repository = $this->createMock(OrderRepository::class);
        $repository->method('findOneByNumber')->willReturn(null);

        $this->expectException(NotFoundHttpException::class);

        $this->createController($repository)->putItem(
            Request::create('/orders/ORD-404', 'PUT'),
            $this->createMock(EntityManagerInterface::class),
            'ORD-404',
        );
    }

    public function testDeleteItem(): void
    {
        $order = (new MyOrder())->setNumber('ORD-1');

        $repository = $this->createMock(OrderRepository::class);
        $repository->expects(static::once())->method('findOneByNumber')->with('ORD-1')->willReturn($order);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(static::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $func) => $func($entityManager))
        ;
        $entityManager->expects(static::once())->method('remove')->with($order);

        $response = $this->createController($repository)->deleteItem($entityManager, 'ORD-1');

        static::assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode());
    }

    public function testDeleteItemNotFound(): void
    {
        $repository = $this->createMock(OrderRepository::class);
        $repository->method('findOneByNumber')->willReturn(null);

        $this->expectException(NotFoundHttpException::class);

        $this->createController($repository)->deleteItem($this->createMock(EntityManagerInterface::class), 'ORD-404');
    }

    private function createController(
        OrderRepository $repository,
        ?FormFactoryInterface $formFactory = null,
        ?object $serializer = null,
    ): OrderController {
        $container = new Container();
        if (null !== $formFactory) {
            $container->set('form.factory', $formFactory);
        }
        if (null !== $serializer) {
            $container->set('serializer', $serializer);
        }

        $controller = new OrderController($repository);
        $controller->setContainer($container);

        return $controller;
    }

    /**
     * @param list<array{data: mixed, format: string, context: array<string, mixed>}> $calls
     */
    private function createSerializer(array &$calls, string $output): object
    {
        return new class($calls, $output) {
            /**
             * @param list<array{data: mixed, format: string, context: array<string, mixed>}> $calls
             */
            public function __construct(
                private array &$calls,
                private readonly string $output,
            ) {
            }

            /**
             * @param array<string, mixed> $context
             */
            public function serialize(mixed $data, string $format, array $context = []): string
            {
                $this->calls[] = [
                    'data' => $data,
                    'format' => $format,
                    'context' => $context,
                ];

                return $this->output;
            }
        };
    }
}
