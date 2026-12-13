<?php
declare(strict_types=1);

namespace App\View;

final class View
{
    public function __construct(private readonly string $dir = __DIR__ . '/../../templates')
    {
    }

    /**
     * @param list<array{type:string,message:string}> $flash
     * @return array{0:int,1:string,2:string}
     */
    public function page(string $title, string $template, array $data = [], int $status = 200, array $flash = []): array
    {
        $content = $this->partial($template, $data);
        $html = $this->partial('layout', ['title' => $title, 'content' => $content, 'flash' => $flash]);
        return [$status, 'text/html; charset=utf-8', $html];
    }

    private function partial(string $template, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $this->dir . '/' . $template . '.php';
        return (string) ob_get_clean();
    }
}
