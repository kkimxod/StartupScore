<?php
declare(strict_types=1);

namespace App\Http;

/**
 * Таблица маршрутов. В шаблоне {name} означает числовой параметр (\d+).
 * Результат match(): found / not_found / method_not_allowed.
 */
final class Router
{
    /** @var list<array{method:string,pattern:string,name:string,regex:string,handler:callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, string $name, callable $handler): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $pattern) . '$#';
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'name' => $name,
            'regex' => $regex,
            'handler' => $handler,
        ];
    }

    /** @return array{status:string,handler?:callable,params?:array<string,string>,allowed?:list<string>} */
    public function match(string $method, string $path): array
    {
        $method = strtoupper($method);
        $allowed = [];
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $m) !== 1) {
                continue;
            }
            if ($route['method'] === $method) {
                $params = array_filter($m, static fn ($k) => is_string($k), ARRAY_FILTER_USE_KEY);
                return ['status' => 'found', 'handler' => $route['handler'], 'params' => $params];
            }
            $allowed[] = $route['method'];
        }

        return $allowed === []
            ? ['status' => 'not_found']
            : ['status' => 'method_not_allowed', 'allowed' => array_values(array_unique($allowed))];
    }

    /** @return list<array{method:string,pattern:string,name:string}> */
    public function routes(): array
    {
        return array_map(
            static fn (array $r) => ['method' => $r['method'], 'pattern' => $r['pattern'], 'name' => $r['name']],
            $this->routes,
        );
    }
}
