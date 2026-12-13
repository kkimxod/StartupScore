<?php
declare(strict_types=1);

namespace App\Controller;

use App\Http\Session;
use App\Security\Auth;
use App\View\View;

/**
 * Базовый класс для всех контроллеров.
 * Здесь собраны мелкие помощники: отрисовать страницу, вернуть JSON, сделать редирект.
 */
abstract class AbstractController
{
    public function __construct(
        protected readonly View $view,
        protected readonly Session $session,
        protected readonly ?Auth $auth = null,
    ) {
    }

    /** @return array{0:int,1:string,2:string} */
    protected function render(string $title, string $template, array $data = [], int $status = 200): array
    {
        // Эти данные нужны почти на каждой странице: токен формы и текущий пользователь.
        $data += [
            'csrf' => $this->session->token(),
            'currentUser' => $this->auth?->user(),
            'isAdmin' => $this->auth?->isAdmin() ?? false,
        ];
        return $this->view->page($title, $template, $data, $status, $this->session->pullFlash());
    }

    /** @return array{0:int,1:string,2:string} */
    protected function error(int $code, string $message): array
    {
        return $this->render('Ошибка', 'error', ['code' => $code, 'message' => $message], $code);
    }

    /** @return array{0:int,1:string,2:string} */
    protected function json(int $status, array $data): array
    {
        return [$status, 'application/json; charset=utf-8', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)];
    }

    /** @return array{0:int,1:string,2:string,3:array<string,string>} */
    protected function redirect(string $location): array
    {
        return [302, 'text/plain; charset=utf-8', '', ['Location' => $location]];
    }
}
