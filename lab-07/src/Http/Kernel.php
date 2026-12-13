<?php
declare(strict_types=1);

namespace App\Http;

use App\Controller\AnalyticsController;
use App\Controller\AuthController;
use App\Controller\ReviewController;
use App\Controller\StartupController;
use App\Controller\SystemController;
use App\Repository\InMemoryUserRepository;
use App\Repository\ReviewRepositoryInterface;
use App\Repository\StartupRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Security\Auth;
use App\View\View;
use PDOException;

/**
 * Собирает приложение: создаёт маршруты и вызывает нужный контроллер.
 * Здесь же два репозитория: стартапы и пользователи.
 */
final class Kernel
{
    private readonly Router $router;
    private readonly SystemController $system;
    private array $localSession = [];

    public function __construct(
        StartupRepositoryInterface $startups,
        ?Session $session = null,
        ?View $view = null,
        ?UserRepositoryInterface $users = null,
        ?ReviewRepositoryInterface $reviews = null,
    ) {
        $session ??= new Session($this->localSession);
        $view ??= new View();
        $users ??= new InMemoryUserRepository();

        // Auth отвечает за вход, выход и роль текущего пользователя.
        $auth = new Auth($session, $users);

        $this->system = new SystemController($view, $session, $auth);
        $startup = new StartupController($view, $session, $startups, $auth, new \App\Validation\StartupValidator(), $reviews);
        $authController = new AuthController($view, $session, $users, $auth);
        $analytics = new AnalyticsController($view, $session, $startups, $auth);

        $this->router = new Router();
        $this->router->add('GET', '/', 'home', [$startup, 'home']);
        $this->router->add('GET', '/health', 'health', [$this->system, 'health']);
        $this->router->add('GET', '/about', 'about', [$this->system, 'about']);
        $this->router->add('GET', '/score', 'score', [$this->system, 'score']);

        // Вход, регистрация и выход.
        $this->router->add('GET', '/login', 'login_form', [$authController, 'loginForm']);
        $this->router->add('POST', '/login', 'login', [$authController, 'login']);
        $this->router->add('GET', '/register', 'register_form', [$authController, 'registerForm']);
        $this->router->add('POST', '/register', 'register', [$authController, 'register']);
        $this->router->add('POST', '/logout', 'logout', [$authController, 'logout']);

        $this->router->add('GET', '/startups/new', 'startup_new', [$startup, 'newForm']);
        $this->router->add('POST', '/startups', 'startup_create', [$startup, 'create']);
        $this->router->add('GET', '/startups/{id}', 'startup_show', [$startup, 'show']);
        $this->router->add('GET', '/startups/{id}/edit', 'startup_edit', [$startup, 'editForm']);
        $this->router->add('POST', '/startups/{id}/edit', 'startup_update', [$startup, 'update']);
        $this->router->add('POST', '/startups/{id}/delete', 'startup_delete', [$startup, 'delete']);
        // Аналитика и сравнение (доступны всем).
        $this->router->add('GET', '/analytics', 'analytics', [$analytics, 'index']);
        $this->router->add('GET', '/compare', 'compare', [$analytics, 'compare']);
        $this->router->add('GET', '/analytics/export.csv', 'analytics_export', [$analytics, 'export']);
        $this->router->add('GET', '/api/analytics', 'api_analytics', [$analytics, 'api']);

        // Отзывы включаются, если передан репозиторий отзывов.
        if ($reviews !== null) {
            $reviewController = new ReviewController($view, $session, $reviews, $startups, $auth);
            $this->router->add('POST', '/startups/{id}/reviews', 'review_create', [$reviewController, 'create']);
            $this->router->add('POST', '/reviews/{id}/delete', 'review_delete', [$reviewController, 'delete']);
        }

        $this->router->add('GET', '/api/startups', 'api_startups', [$startup, 'apiList']);
        $this->router->add('GET', '/api/startups/{id}', 'api_startup', [$startup, 'apiShow']);
    }

    public function router(): Router
    {
        return $this->router;
    }

    /** @return array{0:int,1:string,2:string,3?:array<string,string>} */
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
