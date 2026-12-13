<?php
declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiError;
use App\Api\JsonBody;
use App\Api\Pagination;
use App\Api\ValidationErrors;
use App\Dto\CreateCriterionRequest;
use App\Dto\UpdateCriterionRequest;
use App\Entity\Criterion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/criteria')]
final class CriterionApiController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    private function item(Criterion $criterion): array
    {
        return $this->serializer->normalize($criterion, null, ['groups' => ['criterion:read']]);
    }

    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $p = Pagination::fromRequest($request);
        if (is_string($p)) {
            return ApiError::badRequest($p);
        }

        $qb = $this->em->createQueryBuilder()->select('c')->from(Criterion::class, 'c');
        $search = trim((string) $request->query->get('search', ''));
        if ($search !== '') {
            $qb->andWhere('LOWER(c.name) LIKE :q OR LOWER(c.code) LIKE :q')
               ->setParameter('q', '%' . mb_strtolower($search) . '%');
        }
        $active = $request->query->get('active');
        if ($active !== null && $active !== '') {
            $qb->andWhere('c.active = :active')
               ->setParameter('active', filter_var($active, FILTER_VALIDATE_BOOLEAN));
        }
        $sort = (string) $request->query->get('sort', 'weight');
        $map = ['weight' => 'c.weight', 'name' => 'c.name', 'id' => 'c.id'];
        if (!isset($map[$sort])) {
            return ApiError::badRequest('Неизвестное поле сортировки.');
        }
        $qb->orderBy($map[$sort], $sort === 'weight' ? 'DESC' : 'ASC');

        $total = (int) (clone $qb)->select('COUNT(c.id)')->getQuery()->getSingleScalarResult();
        $qb->setFirstResult(($p->page - 1) * $p->limit)->setMaxResults($p->limit);
        $items = $qb->getQuery()->getResult();

        return new JsonResponse([
            'data' => array_map(fn (Criterion $c) => $this->item($c), $items),
            'meta' => ['page' => $p->page, 'limit' => $p->limit, 'total' => $total],
        ]);
    }

    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $criterion = $this->em->find(Criterion::class, $id);
        if ($criterion === null) {
            return ApiError::notFound('Критерий не найден.');
        }
        return new JsonResponse($this->item($criterion));
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $body = JsonBody::read($request);
        if ($body instanceof JsonResponse) {
            return $body;
        }

        $dto = new CreateCriterionRequest();
        $dto->code = trim((string) ($body['code'] ?? ''));
        $dto->name = trim((string) ($body['name'] ?? ''));
        $dto->description = trim((string) ($body['description'] ?? ''));
        $dto->weight = (float) ($body['weight'] ?? 1.0);
        $dto->maxScore = (int) ($body['maxScore'] ?? 10);
        $dto->active = (bool) ($body['active'] ?? true);

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return ValidationErrors::toResponse($errors);
        }

        if ($this->em->getRepository(Criterion::class)->findOneBy(['code' => $dto->code]) !== null) {
            return ApiError::badRequest('Критерий с таким кодом уже существует.');
        }

        $criterion = new Criterion();
        $criterion->code = $dto->code;
        $criterion->name = $dto->name;
        $criterion->description = $dto->description;
        $criterion->weight = $dto->weight;
        $criterion->maxScore = $dto->maxScore;
        $criterion->active = $dto->active;
        $this->em->persist($criterion);
        $this->em->flush();

        return new JsonResponse($this->item($criterion), 201, ['Location' => '/api/criteria/' . $criterion->id]);
    }

    #[Route('/{id}', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $criterion = $this->em->find(Criterion::class, $id);
        if ($criterion === null) {
            return ApiError::notFound('Критерий не найден.');
        }

        $body = JsonBody::read($request);
        if ($body instanceof JsonResponse) {
            return $body;
        }

        $dto = new UpdateCriterionRequest();
        $dto->code = trim((string) ($body['code'] ?? $criterion->code));
        $dto->name = trim((string) ($body['name'] ?? $criterion->name));
        $dto->description = trim((string) ($body['description'] ?? $criterion->description));
        $dto->weight = (float) ($body['weight'] ?? $criterion->weight);
        $dto->maxScore = (int) ($body['maxScore'] ?? $criterion->maxScore);
        $dto->active = (bool) ($body['active'] ?? $criterion->active);

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return ValidationErrors::toResponse($errors);
        }

        $criterion->code = $dto->code;
        $criterion->name = $dto->name;
        $criterion->description = $dto->description;
        $criterion->weight = $dto->weight;
        $criterion->maxScore = $dto->maxScore;
        $criterion->active = $dto->active;
        $this->em->flush();

        return new JsonResponse($this->item($criterion));
    }

    #[Route('/{id}', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id): JsonResponse
    {
        $criterion = $this->em->find(Criterion::class, $id);
        if ($criterion === null) {
            return ApiError::notFound('Критерий не найден.');
        }

        $this->em->remove($criterion);
        $this->em->flush();

        return new JsonResponse(null, 204);
    }
}
