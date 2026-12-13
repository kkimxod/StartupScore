<?php
declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiError;
use App\Entity\Media;
use App\Service\MediaStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/media')]
final class MediaApiController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MediaStorage $storage,
    ) {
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
            'url' => '/api/media/' . $m->id,
        ];
    }

    #[Route('', methods: ['POST'])]
    public function upload(Request $request): JsonResponse
    {
        $file = $request->files->get('file');
        if ($file === null) {
            return ApiError::badRequest('Передайте файл в поле file.');
        }
        $media = $this->storage->store($file);

        return new JsonResponse($this->item($media), 201);
    }

    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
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

    #[Route('/{id}', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id): JsonResponse
    {
        $media = $this->em->find(Media::class, $id);
        if ($media === null) {
            return ApiError::notFound('Файл не найден.');
        }
        $this->storage->delete($media);

        return new JsonResponse(null, 204);
    }
}
