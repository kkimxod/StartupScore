<?php
declare(strict_types=1);

namespace App\Http;

use App\Controller\StartupController;
use App\Controller\SystemController;
use App\Repository\StartupRepositoryInterface;
use App\View\View;
use PDOException;

final class Kernel
{
    private readonly Router $router;
    private readonly SystemController $system;
    private array $localSession = [];

    public function __construct(StartupRepositoryInterface $startups, ?Session $session = null, ?View $view = null)
    {
        $session ??= new Session($this->localSession);
        $view ??= new View();

        $this->system = new SystemController($view, $session);
        $startup = new StartupController($view, $session, $startups);

        $this->router = new Router();
        $this->router->add('GET', '/', 'home', [$startup, 'home']);
        $this->router->add('GET', '/health', 'health', [$this->system, 'health']);
        $this->router->add('GET', '/about', 'about', [$this->system, 'about']);
        $this->router->add('GET', '/score', 'score', [$this->system, 'score']);
        $this->router->add('GET', '/startups/new', 'startup_new', [$startup, 'newForm']);
        $this->router->add('POST', '/startups', 'startup_create', [$startup, 'create']);
        $this->router->add('GET', '/startups/{id}', 'startup_show', [$startup, 'show']);
        $this->router->add('GET', '/startups/{id}/edit', 'startup_edit', [$startup, 'editForm']);
        $this->router->add('POST', '/startups/{id}/edit', 'startup_update', [$startup, 'update']);
        $this->router->add('POST', '/startups/{id}/delete', 'startup_delete', [$startup, 'delete']);
        $this->router->add('GET', '/api/startups', 'api_startups', [$startup, 'apiList']);
        $this->router->add('GET', '/api/startups/{id}', 'api_startup', [$startup, 'apiShow']);
    }

    public function router(): Router
    {
        return $this->router;
    }

    /**
     * @return array{0:int,1:string,2:string,3?:array<string,string>} статус, Content-Type, тело, заголовки
     */
    public function handle(string $method, string $path, array $query = [], array $post = []): array
    {
        try {
            $match = $this->router->match($method, $path);
            return match ($match['status']) {
                'found' => ($match['handler'])($match['params'], $query, $post),
                'method_not_allowed' => $this->system->methodNotAllowed($match['allowed']),
                default => $this->system->notFound($path),
            };
        } catch (PDOException) {
            return $this->system->unavailable($path);
        }
    }
}
