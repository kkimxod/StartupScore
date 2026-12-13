<?php
declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiError;
use App\Api\JsonBody;
use App\Api\Pagination;
use App\Api\ValidationErrors;
use App\Dto\CreateEvaluationRequest;
use App\Entity\Criterion;
use App\Entity\Evaluation;
use App\Entity\EvaluationScore;
use App\Entity\Startup;
use App\Entity\User;
use App\Service\WeightedScoreService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/evaluations')]
final class EvaluationApiController
{
    private const STATUSES = ['draft', 'submitted', 'approved', 'rejected'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
        private readonly WeightedScoreService $weightedScore,
    ) {
    }

    private function item(Evaluation $evaluation): array
    {
        $data = $this->serializer->normalize($evaluation, null, ['groups' => ['evaluation:read']]);
        $data['startupId'] = $evaluation->startup?->id;
        $data['expertId'] = $evaluation->expert?->id;
        unset($data["startup"], $data["expert"]);
        $data["scores"] = array_map(static fn ($s) => ["id" => $s->id, "criterionId" => $s->criterion?->id, "code" => $s->criterion?->code, "name" => $s->criterion?->name, "weight" => $s->criterion?->weight, "maxScore" => $s->criterion?->maxScore, "score" => $s->score], $evaluation->scores->toArray());

        return $data;
    }

    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $p = Pagination::fromRequest($request);
        if (is_string($p)) {
            return ApiError::badRequest($p);
        }

        $qb = $this->em->createQueryBuilder()->select('e')->from(Evaluation::class, 'e');
        $startupId = $request->query->get('startupId');
        if ($startupId !== null && $startupId !== '') {
            $qb->andWhere('e.startup = :startup')->setParameter('startup', (int) $startupId);
        }
        $status = (string) $request->query->get('status', '');
        if ($status !== '') {
            if (!in_array($status, self::STATUSES, true)) {
                return ApiError::badRequest('Неизвестный статус.');
            }
            $qb->andWhere('e.status = :status')->setParameter('status', $status);
        }
        $qb->orderBy('e.id', 'DESC');

        $total = (int) (clone $qb)->select('COUNT(e.id)')->getQuery()->getSingleScalarResult();
        $qb->setFirstResult(($p->page - 1) * $p->limit)->setMaxResults($p->limit);
        $items = $qb->getQuery()->getResult();

        return new JsonResponse([
            'data' => array_map(fn (Evaluation $e) => $this->item($e), $items),
            'meta' => ['page' => $p->page, 'limit' => $p->limit, 'total' => $total],
        ]);
    }

    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\\d+'])]
    public function show(int $id): JsonResponse
    {
        $evaluation = $this->em->find(Evaluation::class, $id);
        if ($evaluation === null) {
            return ApiError::notFound('Оценка не найдена.');
        }

        return new JsonResponse($this->item($evaluation));
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $body = JsonBody::read($request);
        if ($body instanceof JsonResponse) {
            return $body;
        }

        $dto = new CreateEvaluationRequest();
        $dto->startupId = (int) ($body['startupId'] ?? 0);
        $dto->expertId = (int) ($body['expertId'] ?? 0);
        $dto->comment = trim((string) ($body['comment'] ?? ''));
        $dto->status = (string) ($body['status'] ?? 'draft');
        $dto->scores = is_array($body['scores'] ?? null) ? $body['scores'] : [];

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return ValidationErrors::toResponse($errors);
        }

        $startup = $this->em->find(Startup::class, $dto->startupId);
        if ($startup === null) {
            return ApiError::notFound('Стартап не найден.');
        }
        $expert = $this->em->find(User::class, $dto->expertId);
        if ($expert === null) {
            return ApiError::notFound('Эксперт не найден.');
        }

        $evaluation = new Evaluation();
        $evaluation->startup = $startup;
        $evaluation->expert = $expert;
        $evaluation->comment = $dto->comment;
        $evaluation->status = $dto->status;

        $seen = [];
        foreach ($dto->scores as $row) {
            $criterionId = (int) ($row['criterionId'] ?? 0);
            $value = (int) ($row['score'] ?? 0);

            $criterion = $this->em->find(Criterion::class, $criterionId);
            if ($criterion === null) {
                return ApiError::badRequest('Критерий #' . $criterionId . ' не найден.');
            }
            if (isset($seen[$criterionId])) {
                return ApiError::badRequest('Критерий #' . $criterionId . ' указан дважды.');
            }
            if ($value < 0 || $value > $criterion->maxScore) {
                return ApiError::badRequest('Балл по критерию #' . $criterionId . ' должен быть от 0 до ' . $criterion->maxScore . '.');
            }
            $seen[$criterionId] = true;

            $score = new EvaluationScore();
            $score->evaluation = $evaluation;
            $score->criterion = $criterion;
            $score->score = $value;
            $evaluation->scores->add($score);
        }

        $total = $this->weightedScore->recalculate($evaluation);
        if ($evaluation->status === 'approved') {
            $startup->score = $total;
        }

        $this->em->persist($evaluation);
        $this->em->flush();

        return new JsonResponse($this->item($evaluation), 201, ['Location' => '/api/evaluations/' . $evaluation->id]);
    }

    #[Route('/{id}/status', methods: ['PATCH'], requirements: ['id' => '\\d+'])]
    public function updateStatus(int $id, Request $request): JsonResponse
    {
        $evaluation = $this->em->find(Evaluation::class, $id);
        if ($evaluation === null) {
            return ApiError::notFound('Оценка не найдена.');
        }

        $body = JsonBody::read($request);
        if ($body instanceof JsonResponse) {
            return $body;
        }

        $status = (string) ($body['status'] ?? '');
        if (!in_array($status, self::STATUSES, true)) {
            return ApiError::badRequest('Неизвестный статус.');
        }

        $evaluation->status = $status;
        $total = $this->weightedScore->recalculate($evaluation);
        if ($status === 'approved' && $evaluation->startup !== null) {
            $evaluation->startup->score = $total;
        }
        $this->em->flush();

        return new JsonResponse($this->item($evaluation));
    }

    #[Route('/{id}', methods: ['DELETE'], requirements: ['id' => '\\d+'])]
    public function delete(int $id): JsonResponse
    {
        $evaluation = $this->em->find(Evaluation::class, $id);
        if ($evaluation === null) {
            return ApiError::notFound('Оценка не найдена.');
        }

        $this->em->remove($evaluation);
        $this->em->flush();

        return new JsonResponse(null, 204);
    }
}
