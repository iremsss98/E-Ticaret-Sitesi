<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Basit yönlendirici. Yollar parametre içerebilir:
 *   {id}   → yalnızca rakam, int olarak verilir:   /ilan/{id}
 *   {slug} → küçük harf, rakam ve tire, metin:     /kategori/{slug}
 */
final class Router
{
    /** @var array<int, array{method: string, regex: string, handler: callable|array}> */
    private array $routes = [];

    public function get(string $pattern, callable|array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable|array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function add(string $method, string $pattern, callable|array $handler): void
    {
        $regex = '#^' . preg_replace_callback(
            '#\{(\w+)\}#',
            static fn ($m) => $m[1] === 'slug' ? '(?P<slug>[a-z0-9]+(?:-[a-z0-9]+)*)' : '(?P<' . $m[1] . '>\d+)',
            rtrim($pattern, '/') ?: '/'
        ) . '$#u';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler];
    }

    /**
     * Eşleşen yolu bulur.
     *
     * @return array{0: callable|array, 1: array<string, int|string>}
     * @throws HttpException 404 veya 405
     */
    public function match(string $method, string $path): array
    {
        $path = rtrim($path, '/') ?: '/';
        $allowed = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $method && !($method === 'HEAD' && $route['method'] === 'GET')) {
                $allowed = true;
                continue;
            }
            $params = [];
            foreach (array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY) as $name => $value) {
                $params[$name] = $name === 'slug' ? $value : (int) $value;
            }
            return [$route['handler'], $params];
        }

        throw new HttpException($allowed ? 405 : 404);
    }
}
