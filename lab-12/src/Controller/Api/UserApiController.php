<?php
declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiError;
use App\Api\JsonBody;
use App\Api\Pagination;
use App\Api\ValidationErrors;
use App\Dto\CreateUserRequest;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/users')]
final class UserApiController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    private function item(User $user): array
    {
        return $this->serializer->normalize($user, null, ['groups' => ['user:read']]);
    }

    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $p = Pagination::fromRequest($request);
        if (is_string($p)) {
            return ApiError::badRequest($p);
        }

        $qb = $this->em->createQueryBuilder()->select('u')->from(User::class, 'u');
        $search = trim((string) $request->query->get('search', ''));
        if ($search !== '') {
            $qb->andWhere('LOWER(u.name) LIKE :q OR LOWER(u.email) LIKE :q')
               ->setParameter('q', '%' . mb_strtolower($search) . '%');
        }
        $role = (string) $request->query->get('status', '');
        if ($role !== '') {
            if (!in_array($role, ['user', 'admin'], true)) {
                return ApiError::badRequest('Неизвестная роль в параметре status.');
            }
            $qb->andWhere('u.role = :role')->setParameter('role', $role);
        }
        $sort = (string) $request->query->get('sort', 'id');
        $map = ['id' => 'u.id', 'name' => 'u.name', 'email' => 'u.email', 'created_at' => 'u.createdAt'];
        if (!isset($map[$sort])) {
            return ApiError::badRequest('Неизвестное поле сортировки.');
        }
        $qb->orderBy($map[$sort], 'ASC');

        $total = (int) (clone $qb)->select('COUNT(u.id)')->getQuery()->getSingleScalarResult();
        $qb->setFirstResult(($p->page - 1) * $p->limit)->setMaxResults($p->limit);
        $items = $qb->getQuery()->getResult();

        return new JsonResponse([
            'data' => array_map(fn (User $u) => $this->item($u), $items),
            'meta' => ['page' => $p->page, 'limit' => $p->limit, 'total' => $total],
        ]);
    }

    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $user = $this->em->find(User::class, $id);
        if ($user === null) {
            return ApiError::notFound('Пользователь не найден.');
        }
        return new JsonResponse($this->item($user));
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $body = JsonBody::read($request);
        if ($body instanceof JsonResponse) {
            return $body;
        }

        $dto = new CreateUserRequest();
        $dto->name = trim((string) ($body['name'] ?? ''));
        $dto->email = mb_strtolower(trim((string) ($body['email'] ?? '')));
        $dto->password = (string) ($body['password'] ?? '');
        $dto->role = (string) ($body['role'] ?? 'user');

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return ValidationErrors::toResponse($errors);
        }
        if ($this->em->getRepository(User::class)->findOneBy(['email' => $dto->email]) !== null) {
            return ApiError::response(409, 'Conflict', 'Пользователь с таким email уже существует.');
        }

        $user = new User();
        $user->name = $dto->name;
        $user->email = $dto->email;
        $user->role = $dto->role;
        $user->password = password_hash($dto->password, PASSWORD_DEFAULT);
        $this->em->persist($user);
        $this->em->flush();

        return new JsonResponse($this->item($user), 201, ['Location' => '/api/users/' . $user->id]);
    }

    #[Route('/{id}', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $user = $this->em->find(User::class, $id);
        if ($user === null) {
            return ApiError::notFound('Пользователь не найден.');
        }
        $body = JsonBody::read($request);
        if ($body instanceof JsonResponse) {
            return $body;
        }

        $dto = new CreateUserRequest();
        $dto->name = trim((string) ($body['name'] ?? $user->name));
        $dto->email = mb_strtolower(trim((string) ($body['email'] ?? $user->email)));
        $dto->password = (string) ($body['password'] ?? 'secret123');
        $dto->role = (string) ($body['role'] ?? $user->role);

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return ValidationErrors::toResponse($errors);
        }
        $same = $this->em->getRepository(User::class)->findOneBy(['email' => $dto->email]);
        if ($same !== null && $same->id !== $user->id) {
            return ApiError::response(409, 'Conflict', 'Пользователь с таким email уже существует.');
        }

        $user->name = $dto->name;
        $user->email = $dto->email;
        $user->role = $dto->role;
        if (isset($body['password'])) {
            $user->password = password_hash((string) $body['password'], PASSWORD_DEFAULT);
        }
        $this->em->flush();

        return new JsonResponse($this->item($user));
    }
}
