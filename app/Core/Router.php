<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];
    private array $groupStack = [];

    public function get(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middleware);
    }

    public function patch(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('PATCH', $path, $handler, $middleware);
    }

    public function delete(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    public function any(string $path, array|callable $handler, array $middleware = []): void
    {
        foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'] as $method) {
            $this->addRoute($method, $path, $handler, $middleware);
        }
    }

    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    private function addRoute(string $method, string $path, array|callable $handler, array $middleware = []): void
    {
        $prefix = '';
        $groupMiddleware = [];

        foreach ($this->groupStack as $group) {
            if (isset($group['prefix'])) {
                $prefix .= '/' . trim($group['prefix'], '/');
            }
            if (isset($group['middleware'])) {
                $groupMiddleware = array_merge($groupMiddleware, (array) $group['middleware']);
            }
        }

        $fullPath = '/' . trim($prefix . '/' . trim($path, '/'), '/');
        if ($fullPath === '') {
            $fullPath = '/';
        }

        $combinedMiddleware = array_merge($groupMiddleware, $middleware);
        $pattern = $this->compileRouteRegex($fullPath);

        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $fullPath,
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $combinedMiddleware,
        ];
    }

    private function compileRouteRegex(string $path): string
    {
        // Replace {param} with named capturing group (?P<param>[^/]+)
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->getMethod();
        $path = $request->getPath();

        $matchedRoute = null;
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['pattern'], $path, $matches)) {
                $allowedMethods[] = $route['method'];
                if ($route['method'] === $method) {
                    $matchedRoute = $route;
                    // Extract named parameters
                    $params = [];
                    foreach ($matches as $key => $val) {
                        if (is_string($key)) {
                            $params[$key] = $val;
                        }
                    }
                    $request->setRouteParams($params);
                    break;
                }
            }
        }

        if ($matchedRoute === null) {
            $response = new Response();
            if (!empty($allowedMethods)) {
                $response->setHeader('Allow', implode(', ', array_unique($allowedMethods)));
                return $request->isJson()
                    ? $response->error('Method not allowed', 'METHOD_NOT_ALLOWED', 405)
                    : $response->html('<h1>405 - Method Not Allowed</h1>', 405);
            }

            return $request->isJson()
                ? $response->error('Endpoint not found', 'NOT_FOUND', 404)
                : $response->html('<h1>404 - Not Found</h1>', 404);
        }

        // Middleware pipeline execution
        $pipeline = $matchedRoute['middleware'];
        $handler = $matchedRoute['handler'];

        $runner = function (int $index) use (&$runner, $pipeline, $handler, $request): Response {
            if ($index < count($pipeline)) {
                $middlewareClass = $pipeline[$index];
                $middleware = new $middlewareClass();
                return $middleware->handle($request, function (Request $req) use ($runner, $index): Response {
                    return $runner($index + 1);
                });
            }

            return $this->executeHandler($handler, $request);
        };

        return $runner(0);
    }

    private function executeHandler(array|callable $handler, Request $request): Response
    {
        if (is_callable($handler)) {
            $result = $handler($request);
        } elseif (is_array($handler) && count($handler) === 2) {
            [$controllerClass, $action] = $handler;
            $controller = new $controllerClass();
            $result = $controller->$action($request);
        } else {
            throw new \RuntimeException('Invalid route handler configuration.');
        }

        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result)) {
            return (new Response())->json($result);
        }

        if (is_string($result)) {
            return (new Response())->html($result);
        }

        return new Response();
    }
}
