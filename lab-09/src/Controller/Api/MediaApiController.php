<?php
declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiError;
use App\Entity\Media;
use App\Entity\Product;
use App\Entity\User;
use App\Service\MediaStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MediaApiController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MediaStorage $storage,
    ) {
    }

    private function currentUser(Request $request): ?User
    {
        $id = (int) $request->headers->get('X-User-Id', '0');
        if ($id < 1) {
            return null;
        }

        return $this->em->find(User::class, $id);
    }

    private function item(Media $m): array
    {
        return [
            'id' => $m->id,
            'originalName' => $m->originalName,
            'mimeType' => $m->mimeType,
            'size' => $m->size,
            'checksum' => $m->checksum,
            'width' => $m->width,
            'height' => $m->height,
            'productId' => $m->product?->id,
            'uploadedById' => $m->uploadedBy?->id,
            'url' => '/api/media/' . $m->id,
            'thumbnailUrl' => $m->thumbnailKey !== null ? '/api/media/' . $m->id . '/thumbnail' : null,
        ];
    }

    #[Route('/api/products/{id}/media', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function upload(int $id, Request $request): JsonResponse
    {
        $user = $this->currentUser($request);
        if ($user === null) {
            return new JsonResponse(['detail' => 'Требуется вход.'], 403);
        }

        $product = $this->em->find(Product::class, $id);
        if ($product === null) {
            return ApiError::notFound('Товар не найден.');
        }

        $file = $request->files->get('file');
        if ($file === null) {
            return ApiError::badRequest('Передайте файл в поле file.');
        }

        $media = $this->storage->store($file, $product, $user);

        return new JsonResponse($this->item($media), 201);
    }

    #[Route('/api/media/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): Response
    {
        $media = $this->em->find(Media::class, $id);
        if ($media === null) {
            return ApiError::notFound('Файл не найден.');
        }

        return new Response($this->storage->read($media), 200, [
            'Content-Type' => $media->mimeType,
            'Content-Disposition' => 'inline; filename="' . $media->originalName . '"',
        ]);
    }

    #[Route('/api/media/{id}/thumbnail', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function thumbnail(int $id): Response
    {
        $media = $this->em->find(Media::class, $id);
        if ($media === null) {
            return ApiError::notFound('Файл не найден.');
        }

        $content = $this->storage->readThumbnail($media);
        if ($content === null) {
            return ApiError::notFound('Миниатюра не найдена.');
        }

        return new Response($content, 200, ['Content-Type' => 'image/png']);
    }

    #[Route('/api/media/{id}', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id, Request $request): JsonResponse
    {
        $media = $this->em->find(Media::class, $id);
        if ($media === null) {
            return ApiError::notFound('Файл не найден.');
        }

        $user = $this->currentUser($request);
        if ($user === null) {
            return new JsonResponse(['detail' => 'Требуется вход.'], 403);
        }

        $owner = $media->uploadedBy;
        $isAdmin = $user->role === 'admin';
        if ($owner !== null && $owner->id !== $user->id && !$isAdmin) {
            return new JsonResponse(['detail' => 'Нет прав на удаление этого файла.'], 403);
        }

        $this->storage->delete($media);

        return new JsonResponse(null, 204);
    }
}
