<?php
declare(strict_types=1);

namespace App\Controller;

use App\Http\Session;
use App\View\View;

abstract class AbstractController
{
    public function __construct(
        protected readonly View $view,
        protected readonly Session $session,
    ) {
    }

    /** @return array{0:int,1:string,2:string} */
    protected function render(string $title, string $template, array $data = [], int $status = 200): array
    {
        $data += ['csrf' => $this->session->token()];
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
