<?php
declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\Startup;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->setServerParameter("HTTP_ACCEPT", "application/json");
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $tool = new SchemaTool($this->em);
        $meta = $this->em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($meta);
        $tool->createSchema($meta);
    }

    protected function json(string $method, string $uri, array $data = [], array $headers = []): void
    {
        $this->client->jsonRequest($method, $uri, $data, $headers);
    }

    protected function body(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }

    protected function makeUser(string $email = 'ivan@test.ru', string $role = 'user'): User
    {
        $u = new User();
        $u->name = 'Иван';
        $u->email = $email;
        $u->role = $role;
        $u->password = password_hash('secret123', PASSWORD_DEFAULT);
        $this->em->persist($u);
        $this->em->flush();
        return $u;
    }

    protected function makeStartup(string $name = 'Alpha'): Startup
    {
        $s = new Startup();
        $s->name = $name;
        $s->category = 'FinTech';
        $s->description = 'Описание стартапа для теста.';
        $s->website = 'https://example.test';
        $s->score = 80.0;
        $this->em->persist($s);
        $this->em->flush();
        return $s;
    }
}
