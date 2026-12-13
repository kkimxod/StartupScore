<?php
declare(strict_types=1);

namespace App\Tests;

use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private function router(): Router
    {
        $r = new Router();
        $r->add('GET', '/', 'home', static fn () => 'home');
        $r->add('GET', '/items/{id}', 'item_show', static fn () => 'show');
        $r->add('POST', '/items/{id}', 'item_post', static fn () => 'post');
        return $r;
    }

    public function testFoundWithParams(): void
    {
        $m = $this->router()->match('GET', '/items/42');
        self::assertSame('found', $m['status']);
        self::assertSame(['id' => '42'], $m['params']);
        self::assertSame('show', ($m['handler'])());
    }

    public function testMethodIsPartOfMatch(): void
    {
        self::assertSame('post', ($this->router()->match('POST', '/items/1')['handler'])());
    }

    public function testNotFoundAndNonNumericParam(): void
    {
        self::assertSame('not_found', $this->router()->match('GET', '/nope')['status']);
        self::assertSame('not_found', $this->router()->match('GET', '/items/abc')['status']);
    }

    public function testMethodNotAllowedListsAllowed(): void
    {
        $m = $this->router()->match('DELETE', '/items/1');
        self::assertSame('method_not_allowed', $m['status']);
        self::assertEqualsCanonicalizing(['GET', 'POST'], $m['allowed']);
    }

    public function testRoutesListForDocs(): void
    {
        self::assertCount(3, $this->router()->routes());
        self::assertSame('home', $this->router()->routes()[0]['name']);
    }
}
