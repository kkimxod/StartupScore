<?php
declare(strict_types=1);

namespace App\Service;

use App\Entity\Media;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class MediaStorage
{
    private const MAX_BYTES = 5_000_000;
    private const MAX_SIDE = 6000;
    private const THUMB_SIDE = 400;
    private const ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(
        private readonly FilesystemOperator $mediaStorage,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function store(UploadedFile $file, ?Product $product = null, ?User $user = null): Media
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
        $info = @getimagesizefromstring($contents);
        if (!is_array($info) || $info[0] < 1 || $info[1] < 1) {
            throw new BadRequestHttpException('Файл не является изображением.');
        }

        [$width, $height] = $info;
        if ($width > self::MAX_SIDE || $height > self::MAX_SIDE) {
            throw new BadRequestHttpException('Сторона изображения больше 6000 пикселей.');
        }

        $key = bin2hex(random_bytes(16)) . '.' . self::ALLOWED[$mime];
        $thumbKey = 'thumb_' . $key;

        $media = new Media();
        $media->storageKey = $key;
        $media->thumbnailKey = $thumbKey;
        $media->originalName = $file->getClientOriginalName();
        $media->mimeType = $mime;
        $media->size = strlen($contents);
        $media->checksum = hash('sha256', $contents);
        $media->width = $width;
        $media->height = $height;
        $media->product = $product;
        $media->uploadedBy = $user;

        $written = [];
        try {
            $this->mediaStorage->write($key, $contents);
            $written[] = $key;

            $thumb = $this->makeThumbnail($contents, $width, $height);
            if ($thumb !== null) {
                $this->mediaStorage->write($thumbKey, $thumb);
                $written[] = $thumbKey;
            } else {
                $media->thumbnailKey = null;
            }

            $this->em->persist($media);
            $this->em->flush();
        } catch (\Throwable $e) {
            foreach ($written as $stored) {
                try {
                    $this->mediaStorage->delete($stored);
                } catch (\Throwable) {
                }
            }
            $this->em->clear();
            throw $e;
        }

        return $media;
    }

    private function makeThumbnail(string $contents, int $width, int $height): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }

        $source = @imagecreatefromstring($contents);
        if ($source === false) {
            return null;
        }

        $scale = min(1, self::THUMB_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $thumb = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagepng($thumb);
        $result = (string) ob_get_clean();

        imagedestroy($source);
        imagedestroy($thumb);

        return $result;
    }

    public function delete(Media $media): void
    {
        foreach ([$media->storageKey, $media->thumbnailKey] as $key) {
            if ($key !== null && $this->mediaStorage->fileExists($key)) {
                $this->mediaStorage->delete($key);
            }
        }
        $this->em->remove($media);
        $this->em->flush();
    }

    public function read(Media $media): string
    {
        return $this->mediaStorage->read($media->storageKey);
    }

    public function readThumbnail(Media $media): ?string
    {
        if ($media->thumbnailKey === null || !$this->mediaStorage->fileExists($media->thumbnailKey)) {
            return null;
        }

        return $this->mediaStorage->read($media->thumbnailKey);
    }
}
