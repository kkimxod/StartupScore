<?php
declare(strict_types=1);

namespace App\Tests\Support;

use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToWriteFile;

final class FailingAdapter implements FilesystemAdapter
{
    public function fileExists(string $path): bool { return false; }
    public function directoryExists(string $path): bool { return false; }
    public function write(string $path, string $contents, Config $config): void { throw UnableToWriteFile::atLocation($path, 'storage is down'); }
    public function writeStream(string $path, $contents, Config $config): void { throw UnableToWriteFile::atLocation($path, 'storage is down'); }
    public function read(string $path): string { return ''; }
    public function readStream(string $path) { return fopen('php://memory', 'r'); }
    public function delete(string $path): void {}
    public function deleteDirectory(string $path): void {}
    public function createDirectory(string $path, Config $config): void {}
    public function setVisibility(string $path, string $visibility): void {}
    public function visibility(string $path): FileAttributes { return new FileAttributes($path); }
    public function mimeType(string $path): FileAttributes { return new FileAttributes($path); }
    public function lastModified(string $path): FileAttributes { return new FileAttributes($path); }
    public function fileSize(string $path): FileAttributes { return new FileAttributes($path); }
    public function listContents(string $path, bool $deep): iterable { return []; }
    public function move(string $source, string $destination, Config $config): void {}
    public function copy(string $source, string $destination, Config $config): void {}
}
