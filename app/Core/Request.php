<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private string $method;
    private string $uri;
    private string $path;
    private array $headers = [];
    private array $queryParams = [];
    private array $postParams = [];
    private array $routeParams = [];
    private ?array $jsonPayload = null;
    private string $rawBody = '';
    private ?object $user = null;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->uri = $_SERVER['REQUEST_URI'] ?? '/';
        $this->path = $this->parsePath($this->uri);
        $this->queryParams = $_GET;
        $this->postParams = $_POST;
        $this->headers = $this->extractHeaders();
        $this->rawBody = (string) file_get_contents('php://input');

        if ($this->isJson()) {
            $decoded = json_decode($this->rawBody, true);
            if (is_array($decoded)) {
                $this->jsonPayload = $decoded;
            }
        }
    }

    private function parsePath(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH) ?? '/';

        // Normalize when running inside a subfolder like /WebhookLab or /WebhookLab/public
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $scriptDir = dirname($scriptName);

        if ($scriptDir !== '/' && $scriptDir !== '\\' && str_starts_with($path, $scriptDir)) {
            $path = substr($path, strlen($scriptDir));
        }

        // Also check if base directory prefix applies (e.g. /WebhookLab)
        $appUrl = Config::get('app.url', '');
        $appPath = parse_url($appUrl, PHP_URL_PATH);
        if ($appPath && $appPath !== '/' && str_starts_with($path, $appPath)) {
            $path = substr($path, strlen($appPath));
        }

        $path = '/' . trim($path, '/');
        return $path === '' ? '/' : $path;
    }

    private function extractHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace('_', '-', strtolower(substr($key, 5)));
                $headers[$name] = (string) $value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $name = str_replace('_', '-', strtolower($key));
                $headers[$name] = (string) $value;
            }
        }
        return $headers;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getHeader(string $name, ?string $default = null): ?string
    {
        $normalized = strtolower($name);
        return $this->headers[$normalized] ?? $default;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function isJson(): bool
    {
        $contentType = $this->getHeader('content-type', '');
        return str_contains(strtolower($contentType), 'application/json');
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if ($this->jsonPayload !== null && array_key_exists($key, $this->jsonPayload)) {
            return $this->jsonPayload[$key];
        }
        if (array_key_exists($key, $this->postParams)) {
            return $this->postParams[$key];
        }
        if (array_key_exists($key, $this->queryParams)) {
            return $this->queryParams[$key];
        }
        if (array_key_exists($key, $this->routeParams)) {
            return $this->routeParams[$key];
        }

        return $default;
    }

    public function all(): array
    {
        if ($this->jsonPayload !== null) {
            return array_merge($this->queryParams, $this->jsonPayload, $this->routeParams);
        }
        return array_merge($this->queryParams, $this->postParams, $this->routeParams);
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->queryParams;
        }
        return $this->queryParams[$key] ?? $default;
    }

    public function getRawBody(): string
    {
        return $this->rawBody;
    }

    public function json(): ?array
    {
        return $this->jsonPayload;
    }

    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    public function setUser(?object $user): void
    {
        $this->user = $user;
    }

    public function getUser(): ?object
    {
        return $this->user;
    }

    public function isAjax(): bool
    {
        return $this->getHeader('x-requested-with') === 'XMLHttpRequest' || $this->isJson();
    }
}
