<?php

declare(strict_types=1);

namespace Siganushka\OrderBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Siganushka\GenericBundle\Dto\PageQueryDto;
use Siganushka\OrderBundle\Dto\OrderQueryDto;
use Siganushka\OrderBundle\Exception\OutOfStockException;
use Siganushka\OrderBundle\Form\OrderType;
use Siganushka\OrderBundle\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OrderController extends AbstractController
{
    public function __construct(private readonly OrderRepository $orderRepository)
    {
    }

    public function getCollection(PaginatorInterface $paginator, PageQueryDto $page, #[MapQueryString] OrderQueryDto $dto): Response
    {
        $qb = $this->orderRepository->createQueryBuilderWithQueryDto('o', $dto);
        $query = $this->orderRepository->prepareQuery($qb->getQuery());

        $pagination = $paginator->paginate($query, $page->page, $page->size);

        return $this->json($pagination, context: [
            'groups' => ['order.collection'],
        ]);
    }

    public function postCollection(Request $request, EntityManagerInterface $entityManager): Response
    {
        $entity = $this->orderRepository->createNew();

        $form = $this->createForm(OrderType::class, $entity);
        $form->submit($request->getPayload()->all());

        if (!$form->isValid()) {
            return $this->json($form, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $entityManager->wrapInTransaction(static fn () => $entityManager->persist($entity));
        } catch (OutOfStockException $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        }

        return $this->json($entity, Response::HTTP_CREATED, context: [
            'groups' => ['order.item'],
        ]);
    }

    public function getItem(string $number): Response
    {
        $entity = $this->orderRepository->findOneByNumber($number)
            ?? throw $this->createNotFoundException();

        return $this->json($entity, context: [
            'groups' => ['order.item'],
        ]);
    }

    public function putItem(Request $request, EntityManagerInterface $entityManager, string $number): Response
    {
        $entity = $this->orderRepository->findOneByNumber($number)
            ?? throw $this->createNotFoundException();

        $form = $this->createForm(OrderType::class, $entity);
        $form->submit($request->getPayload()->all(), !$request->isMethod('PATCH'));

        if (!$form->isValid()) {
            return $this->json($form, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $entityManager->wrapInTransaction(static fn () => null);

        return $this->json($entity, context: [
            'groups' => ['order.item'],
        ]);
    }

    public function deleteItem(EntityManagerInterface $entityManager, string $number): Response
    {
        $entity = $this->orderRepository->findOneByNumber($number)
            ?? throw $this->createNotFoundException();

        $entityManager->wrapInTransaction(static fn () => $entityManager->remove($entity));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
