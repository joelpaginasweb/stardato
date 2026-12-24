<?php

declare(strict_types=1);

namespace Stardato;

final class Request
{
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly string $basePath = '',
        private readonly array $query = [],
        private readonly array $input = [],
        private readonly array $headers = [],
        private readonly string $host = '',
        private readonly string $scheme = 'http',
    ) {}

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $rawUri = $_SERVER['REQUEST_URI'] ?? '/';
        $uriPath = parse_url($rawUri, PHP_URL_PATH) ?: '/';

        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $basePath = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');

        if ($basePath !== '' && str_starts_with($uriPath, $basePath)) {
            $uriPath = substr($uriPath, strlen($basePath)) ?: '/';
        }

        $path = '/' . trim($uriPath, '/');

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string) $value;
            }
        }

        $input = $_POST;

        // Fase 2: form-encoded bodies on PUT/PATCH/DELETE do not populate
        // $_POST; parse php://input so $request->input() works uniformly.
        // (Datastar JSON signal bodies are read separately via the SDK.)
        if (in_array($method, ['PUT', 'PATCH', 'DELETE'], true)
            && str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/x-www-form-urlencoded')) {
            parse_str((string) file_get_contents('php://input'), $parsed);
            $input = is_array($parsed) ? $parsed : [];
        }

        $forwardedProto = strtolower(trim((string) (explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? '')));
        $scheme = ($forwardedProto === 'https'
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'))
            ? 'https'
            : 'http';

        return new self(
            method: $method,
            path: $path,
            basePath: $basePath,
            query: $_GET,
            input: $input,
            headers: $headers,
            host: (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''),
            scheme: $scheme,
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function host(): string
    {
        return $this->host;
    }

    public function scheme(): string
    {
        return $this->scheme;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->input[$key] ?? $default;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function isSpaNavigation(): bool
    {
        return $this->header('x-stardato-navigation') === '1';
    }

    public function isDatastar(): bool
    {
        return $this->header('datastar-request') === 'true'
            || isset($this->query['datastar']);
    }
}
