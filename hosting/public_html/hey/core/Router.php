<?php
declare(strict_types=1);

namespace Hey\Core;

final class Router
{
    /** @var array<int, array{method:string,pattern:string,handler:callable|array,middleware:array}> */
    private array $routes = [];

    public function get(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function patch(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('PATCH', $path, $handler, $middleware);
    }

    public function delete(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, callable|array $handler, array $middleware): void
    {
        $path = rtrim($path, '/') ?: '/';
        $this->routes[] = [
            'method' => $method,
            'pattern' => $path,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        // Support method override for limited hosts
        if ($method === 'POST') {
            $override = $request->header('x-http-method-override') ?? $request->input('_method');
            if (is_string($override) && $override !== '') {
                $method = strtoupper($override);
            }
        }

        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            $params = $this->match($route['pattern'], $path);
            if ($params === null) {
                continue;
            }

            foreach ($params as $k => $v) {
                $request->setAttribute($k, $v);
            }

            foreach ($route['middleware'] as $mw) {
                if (is_string($mw) && class_exists($mw)) {
                    $instance = new $mw();
                    $instance->handle($request);
                } elseif (is_callable($mw)) {
                    $mw($request);
                }
            }

            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $action] = $handler;
                $controller = new $class();
                $controller->$action($request);
                return;
            }

            $handler($request);
            return;
        }

        Response::error('مسیر یافت نشد', 404, [], 'NOT_FOUND');
    }

    /** @return array<string, string>|null */
    private function match(string $pattern, string $path): ?array
    {
        $pattern = rtrim($pattern, '/') ?: '/';
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (!preg_match($regex, $path, $matches)) {
            return null;
        }

        $params = [];
        foreach ($matches as $k => $v) {
            if (!is_int($k)) {
                $params[$k] = $v;
            }
        }
        return $params;
    }
}
