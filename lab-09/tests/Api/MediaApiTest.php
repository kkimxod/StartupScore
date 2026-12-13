<?php
declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\Media;
use App\Entity\Product;
use App\Service\MediaStorage;
use App\Tests\Support\FailingAdapter;
use League\Flysystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class MediaApiTest extends ApiTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    private const JPEG = '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AVN//2Q==';

    private ?int $userId = null;

    private function tempFile(string $bytes, string $ext): string
    {
        $path = tempnam(sys_get_temp_dir(), 'media') . '.' . $ext;
        file_put_contents($path, base64_decode($bytes));

        return $path;
    }

    private function req(string $method, string $uri, array $files = []): void
    {
        $server = ['HTTP_ACCEPT' => 'application/json'];
        if ($this->userId !== null) {
            $server['HTTP_X_USER_ID'] = (string) $this->userId;
        }
        $this->client->request($method, $uri, [], $files, $server);
    }

    private function upload(string $path, string $name, string $mime, int $productId): void
    {
        $file = new UploadedFile($path, $name, $mime, null, true);
        $this->req('POST', '/api/products/' . $productId . '/media', ['file' => $file]);
    }

    private function makeProduct(): Product
    {
        $p = new Product();
        $p->name = 'Клавиатура';
        $p->priceCents = 125000;
        $this->em->persist($p);
        $this->em->flush();

        return $p;
    }

    public function testValidPng(): void
    {
        $this->userId = (int) $this->makeUser()->id;
        $product = $this->makeProduct();

        $this->upload($this->tempFile(self::PNG, 'png'), 'pixel.png', 'image/png', (int) $product->id);

        self::assertResponseStatusCodeSame(201);
        $body = $this->body();
        self::assertSame('image/png', $body['mimeType']);
        self::assertSame(1, $body['width']);
        self::assertSame($product->id, $body['productId']);
    }

    public function testValidJpeg(): void
    {
        $this->userId = (int) $this->makeUser()->id;
        $product = $this->makeProduct();

        $this->upload($this->tempFile(self::JPEG, 'jpg'), 'photo.jpg', 'image/jpeg', (int) $product->id);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('image/jpeg', $this->body()['mimeType']);
    }

    public function testTooLarge(): void
    {
        $this->userId = (int) $this->makeUser()->id;
        $product = $this->makeProduct();

        $path = tempnam(sys_get_temp_dir(), 'big') . '.png';
        file_put_contents($path, str_repeat('A', 5_000_001));

        $this->upload($path, 'big.png', 'image/png', (int) $product->id);
        self::assertResponseStatusCodeSame(400);
    }

    public function testUnknownMime(): void
    {
        $this->userId = (int) $this->makeUser()->id;
        $product = $this->makeProduct();

        $path = tempnam(sys_get_temp_dir(), 'txt') . '.txt';
        file_put_contents($path, 'hello');

        $this->upload($path, 'note.txt', 'text/plain', (int) $product->id);
        self::assertResponseStatusCodeSame(400);
    }

    public function testPhpFileRenamedToJpg(): void
    {
        $this->userId = (int) $this->makeUser()->id;
        $product = $this->makeProduct();

        $path = tempnam(sys_get_temp_dir(), 'php') . '.jpg';
        file_put_contents($path, '<?php echo "hacked";');

        $this->upload($path, 'photo.jpg', 'image/jpeg', (int) $product->id);
        self::assertResponseStatusCodeSame(400);
    }

    public function testDeleteOwnFile(): void
    {
        $this->userId = (int) $this->makeUser()->id;
        $product = $this->makeProduct();

        $this->upload($this->tempFile(self::PNG, 'png'), 'pixel.png', 'image/png', (int) $product->id);
        $id = $this->body()['id'];

        $this->req('DELETE', '/api/media/' . $id);
        self::assertResponseStatusCodeSame(204);

        $this->req('GET', '/api/media/' . $id);
        self::assertResponseStatusCodeSame(404);
    }

    public function testMissingMedia(): void
    {
        $this->req('GET', '/api/media/999');
        self::assertResponseStatusCodeSame(404);
    }

    public function testCannotDeleteOthersFile(): void
    {
        $this->userId = (int) $this->makeUser('owner@test.ru')->id;
        $product = $this->makeProduct();

        $this->upload($this->tempFile(self::PNG, 'png'), 'pixel.png', 'image/png', (int) $product->id);
        $id = $this->body()['id'];

        $this->userId = (int) $this->makeUser('other@test.ru')->id;
        $this->req('DELETE', '/api/media/' . $id);
        self::assertResponseStatusCodeSame(403);
    }

    public function testUploadWithoutLoginIsRejected(): void
    {
        $product = $this->makeProduct();
        $this->upload($this->tempFile(self::PNG, 'png'), 'pixel.png', 'image/png', (int) $product->id);

        self::assertResponseStatusCodeSame(403);
    }

    public function testStorageFailureLeavesNoRecord(): void
    {
        $product = $this->makeProduct();
        $storage = new MediaStorage(new Filesystem(new FailingAdapter()), $this->em);
        $file = new UploadedFile($this->tempFile(self::PNG, 'png'), 'pixel.png', 'image/png', null, true);

        try {
            $storage->store($file, $product, null);
            self::fail('Ожидалось исключение хранилища.');
        } catch (\Throwable) {
            self::assertSame(0, $this->em->getRepository(Media::class)->count([]));
        }
    }
}
