<?php
declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiError;
use App\Api\JsonBody;
use App\Api\Pagination;
use App\Api\ValidationErrors;
use App\Dto\CreateReviewRequest;
use App\Dto\UpdateReviewStatusRequest;
use App\Entity\Review;
use App\Entity\Startup;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/reviews')]
final class ReviewApiController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    private function item(Review $review): array
    {
        $data = $this->serializer->normalize($review, null, ['groups' => ['review:read']]);
        $data['startupId'] = $review->startup?->id;
        $data['userId'] = $review->user?->id;
        return $data;
    }

    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $p = Pagination::fromRequest($request);
        if (is_string($p)) {
            return ApiError::badRequest($p);
        }

        $qb = $this->em->createQueryBuilder()->select('r')->from(Review::class, 'r');
        $status = (string) $request->query->get('status', '');
        if ($status !== '') {
            if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
                return ApiError::badRequest('Неизвестный статус.');
            }
            $qb->andWhere('r.status = :status')->setParameter('status', $status);
        }
        $search = trim((string) $request->query->get('search', ''));
        if ($search !== '') {
            $qb->andWhere('LOWER(r.text) LIKE :q')->setParameter('q', '%' . mb_strtolower($search) . '%');
        }
        $sort = (string) $request->query->get('sort', 'id');
        $map = ['id' => 'r.id', 'rating' => 'r.rating', 'created_at' => 'r.createdAt'];
        if (!isset($map[$sort])) {
            return ApiError::badRequest('Неизвестное поле сортировки.');
        }
        $qb->orderBy($map[$sort], 'DESC');

        $total = (int) (clone $qb)->select('COUNT(r.id)')->getQuery()->getSingleScalarResult();
        $qb->setFirstResult(($p->page - 1) * $p->limit)->setMaxResults($p->limit);
        $items = $qb->getQuery()->getResult();

        return new JsonResponse([
            'data' => array_map(fn (Review $r) => $this->item($r), $items),
            'meta' => ['page' => $p->page, 'limit' => $p->limit, 'total' => $total],
        ]);
    }

    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $review = $this->em->find(Review::class, $id);
        if ($review === null) {
            return ApiError::notFound('Отзыв не найден.');
        }
        return new JsonResponse($this->item($review));
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $body = JsonBody::read($request);
        if ($body instanceof JsonResponse) {
            return $body;
        }

        $dto = new CreateReviewRequest();
        $dto->startupId = (int) ($body['startupId'] ?? 0);
        $dto->userId = (int) ($body['userId'] ?? 0);
        $dto->rating = (int) ($body['rating'] ?? 0);
        $dto->text = trim((string) ($body['text'] ?? ''));

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return ValidationErrors::toResponse($errors);
        }

        $startup = $this->em->find(Startup::class, $dto->startupId);
        if ($startup === null) {
            return ApiError::notFound('Стартап не найден.');
        }
        $user = $this->em->find(User::class, $dto->userId);
        if ($user === null) {
            return ApiError::notFound('Пользователь не найден.');
        }

        $review = new Review();
        $review->startup = $startup;
        $review->user = $user;
        $review->rating = $dto->rating;
        $review->text = $dto->text;
        $review->status = 'pending';
        $this->em->persist($review);
        $this->em->flush();

        return new JsonResponse($this->item($review), 201, ['Location' => '/api/reviews/' . $review->id]);
    }

    #[Route('/{id}/status', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function updateStatus(int $id, Request $request): JsonResponse
    {
        if ($request->headers->get('X-Role') !== 'admin') {
            return ApiError::response(403, 'Forbidden', 'Нужна роль администратора.');
        }
        $review = $this->em->find(Review::class, $id);
        if ($review === null) {
            return ApiError::notFound('Отзыв не найден.');
        }
        $body = JsonBody::read($request);
        if ($body instanceof JsonResponse) {
            return $body;
        }

        $dto = new UpdateReviewStatusRequest();
        $dto->status = (string) ($body['status'] ?? '');
        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return ValidationErrors::toResponse($errors);
        }
        if ($review->status === $dto->status) {
            return ApiError::response(409, 'Conflict', 'Отзыв уже в этом статусе.');
        }

        $review->status = $dto->status;
        $this->em->flush();

        return new JsonResponse($this->item($review));
    }
}
