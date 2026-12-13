<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Customer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class CustomerApiController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('/api/customers', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $q = trim((string) $request->query->get('search', ''));
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(50, max(1, (int) $request->query->get('limit', 10)));

        $qb = $this->em->createQueryBuilder()
            ->select('c')
            ->from(Customer::class, 'c')
            ->orderBy('c.id', 'ASC');

        if ($q !== '') {
            $qb->andWhere('c.name LIKE :q OR c.email LIKE :q')
                ->setParameter('q', '%' . $q . '%');
        }

        $total = (int) (clone $qb)->select('count(c.id)')
            ->getQuery()->getSingleScalarResult();

        $items = $qb->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->json([
            'data' => array_map(fn (Customer $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'email' => $c->email,
            ], $items),
            'meta' => ['page' => $page, 'limit' => $limit, 'total' => $total],
        ]);
    }

    #[Route('/api/customers', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        if (!$this->isCsrfTokenValid('ajax_customer_create', $request->headers->get('X-CSRF-Token'))) {
            return $this->json([
                'type' => 'about:blank',
                'title' => 'Запрос отклонен',
                'status' => 403,
                'detail' => 'Недействительный CSRF-токен.',
                'errors' => [],
            ], 403);
        }

        $data = json_decode($request->getContent() ?: '{}', true) ?: [];
        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Укажите имя.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Укажите корректный email.';
        }
        if ($errors === [] && $this->em->getRepository(Customer::class)->findOneBy(['email' => $email]) !== null) {
            $errors['email'] = 'Клиент с таким email уже есть.';
        }

        if ($errors !== []) {
            return $this->json([
                'type' => 'about:blank',
                'title' => 'Неверные данные',
                'status' => 422,
                'detail' => 'Проверьте введенные данные.',
                'errors' => $errors,
            ], 422);
        }

        $customer = new Customer();
        $customer->name = $name;
        $customer->email = $email;

        $this->em->persist($customer);
        $this->em->flush();

        return $this->json([
            'id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
        ], 201);
    }
}