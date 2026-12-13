<?php
declare(strict_types=1);

namespace App\Tests\Api;

use Symfony\Component\HttpFoundation\File\UploadedFile;

final class MediaApiTest extends ApiTestCase
{
    private function pngFile(): UploadedFile
    {
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $path = tempnam(sys_get_temp_dir(), 'png') . '.png';
        file_put_contents($path, $bytes);

        return new UploadedFile($path, 'pixel.png', 'image/png', null, true);
    }

    public function testUploadPng(): void
    {
        $this->client->request('POST', '/api/media', [], ['file' => $this->pngFile()], ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(201);
        $body = $this->body();
        self::assertGreaterThan(0, $body['id']);
        self::assertSame('pixel.png', $body['originalName']);
        self::assertSame('image/png', $body['mimeType']);
        self::assertSame(1, $body['width']);
        self::assertSame(1, $body['height']);

        $this->client->request('GET', '/api/media/' . $body['id']);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'image/png');
    }

    public function testRejectsNonImage(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'txt') . '.txt';
        file_put_contents($path, 'hello');
        $file = new UploadedFile($path, 'note.txt', 'text/plain', null, true);

        $this->client->request('POST', '/api/media', [], ['file' => $file], ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(400);
    }

    public function testDelete(): void
    {
        $this->client->request('POST', '/api/media', [], ['file' => $this->pngFile()], ['HTTP_ACCEPT' => 'application/json']);
        $id = $this->body()['id'];

        $this->client->request('DELETE', '/api/media/' . $id);
        self::assertResponseStatusCodeSame(204);
    }
}
