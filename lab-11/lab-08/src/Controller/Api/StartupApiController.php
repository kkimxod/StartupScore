<?php
declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiError;
use App\Api\JsonBody;
use App\Api\Pagination;
use App\Api\ValidationErrors;
use App\Dto\CreateStartupRequest;
use App\Entity\Startup;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/startups')]
final class StartupApiController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    private function item(Startup $startup): array
    {
        return $this->serializer->normalize($startup, null, ['groups' => ['startup:read']]);
    }

    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $p = Pagination::fromRequest($request);
        if (is_string($p)) {
            return ApiError::badRequest($p);
        }

        $qb = $this->em->createQueryBuilder()->select('s')->from(Startup::class, 's');
        $search = trim((string) $request->query->get('search', ''));
        if ($search !== '') {
            $qb->andWhere('LOWER(s.name) LIKE :q OR LOWER(s.category) LIKE :q')
               ->setParameter('q', '%' . mb_strtolower($search) . '%');
        }
        $status = (string) $request->query->get('status', '');
        if ($status !== '') {
            if (!in_array($status, ['active', 'archived'], true)) {
                return ApiError::badRequest('Неизвестный статус.');
            }
            $qb->andWhere('s.status = :status')->setParameter('status', $status);
        }
        $sort = (string) $request->query->get('sort', 'score');
        $map = ['score' => 's.score', 'name' => 's.name', 'year' => 's.foundedYear', 'id' => 's.id'];
        if (!isset($map[$sort])) {
            return ApiError::badRequest('Неизвестное поле сортировки.');
        }
        $qb->orderBy($map[$sort], $sort === 'name' ? 'ASC' : 'DESC');

        $total = (int) (clone $qb)->select('COUNT(s.id)')->getQuery()->getSingleScalarResult();
        $qb->setFirstResult(($p->page - 1) * $p->limit)->setMaxResults($p->limit);
        $items = $qb->getQuery()->getResult();

        return new JsonResponse([
            'data' => array_map(fn (Startup $s) => $this->item($s), $items),
            'meta' => ['page' => $p->page, 'limit' => $p->limit, 'total' => $total],
        ]);
    }

    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $startup = $this->em->find(Startup::class, $id);
        if ($startup === null) {
            return ApiError::notFound('Стартап не найден.');
        }
        return new JsonResponse($this->item($startup));
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $body = JsonBody::read($request);
        if ($body instanceof JsonResponse) {
            return $body;
        }

        $dto = new CreateStartupRequest();
        $dto->name = trim((string) ($body['name'] ?? ''));
        $dto->category = trim((string) ($body['category'] ?? ''));
        $dto->description = trim((string) ($body['description'] ?? ''));
        $dto->foundedYear = (int) ($body['foundedYear'] ?? 2020);
        $dto->website = trim((string) ($body['website'] ?? ''));
        $dto->score = (float) ($body['score'] ?? 0);
        $dto->status = (string) ($body['status'] ?? 'active');

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return ValidationErrors::toResponse($errors);
        }

        $startup = new Startup();
        $startup->name = $dto->name;
        $startup->category = $dto->category;
        $startup->description = $dto->description;
        $startup->foundedYear = $dto->foundedYear;
        $startup->website = $dto->website;
        $startup->score = $dto->score;
        $startup->status = $dto->status;
        $this->em->persist($startup);
        $this->em->flush();

        return new JsonResponse($this->item($startup), 201, ['Location' => '/api/startups/' . $startup->id]);
    }
}
