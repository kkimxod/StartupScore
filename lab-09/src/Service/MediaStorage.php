<?php
declare(strict_types=1);

namespace App\Service;

use App\Entity\Media;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class MediaStorage
{
    private const MAX_BYTES = 5_000_000;
    private const ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(
        private readonly FilesystemOperator $mediaStorage,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function store(UploadedFile $file): Media
    {
        if (!$file->isValid()) {
            throw new BadRequestHttpException('Файл не загружен.');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            throw new BadRequestHttpException('Файл больше 5 МБ.');
        }
        $mime = (string) $file->getMimeType();
        if (!isset(self::ALLOWED[$mime])) {
            throw new BadRequestHttpException('Разрешены только JPEG, PNG и WebP.');
        }

        $contents = (string) file_get_contents($file->getPathname());
        $key = bin2hex(random_bytes(16)) . '.' . self::ALLOWED[$mime];
        $this->mediaStorage->write($key, $contents);

        $media = new Media();
        $media->storageKey = $key;
        $media->originalName = $file->getClientOriginalName();
        $media->mimeType = $mime;
        $media->size = strlen($contents);
        $media->checksum = hash('sha256', $contents);

        $info = @getimagesizefromstring($contents);
        if (is_array($info)) {
            [$media->width, $media->height] = $info;
        }

        $this->em->persist($media);
        $this->em->flush();

        return $media;
    }

    public function delete(Media $media): void
    {
        if ($this->mediaStorage->fileExists($media->storageKey)) {
            $this->mediaStorage->delete($media->storageKey);
        }
        $this->em->remove($media);
        $this->em->flush();
    }

    public function read(Media $media): string
    {
        return $this->mediaStorage->read($media->storageKey);
    }
}
