<?php

declare(strict_types=1);

namespace Stardato;

final class Router
{
    private readonly string $pagesDir;

    public function __construct(string $pagesDir)
    {
        $real = realpath($pagesDir);
        if ($real === false || !is_dir($real)) {
            throw new HttpException(500, 'Pages directory not found.');
        }
        $this->pagesDir = $real;
    }

    /**
     * Resolves a URI path to a PHP file inside pages/ and its route parameters.
     *
     * @return array{file: string, params: array<string, string>}
     */
    public function resolve(string $path, string $method = 'GET'): array
    {
        if (str_contains($path, '..')) {
            throw new HttpException(404, 'Not Found');
        }

        $trimmed = trim($path, '/');
        $segments = $trimmed === '' ? [] : explode('/', $trimmed);

        foreach ($segments as $segment) {
            if ($segment === '' || str_contains($segment, "\0")) {
                throw new HttpException(404, 'Not Found');
            }
        }

        $params = [];
        $file = $this->matchSegments($this->pagesDir, $segments, $params);

        if ($file === null) {
            throw new HttpException(404, 'Page not found.');
        }

        $realFile = realpath($file);
        if ($realFile === false || !str_starts_with($realFile, $this->pagesDir)) {
            throw new HttpException(404, 'Not Found');
        }

        if (!in_array(strtoupper($method), ['GET', 'POST'], true)) {
            throw new HttpException(405, 'Method Not Allowed', ['Allow' => 'GET, POST']);
        }

        return ['file' => $realFile, 'params' => $params];
    }

    /**
     * @param string[] $segments
     * @param array<string, string> $params
     */
    private function matchSegments(string $dir, array $segments, array &$params): ?string
    {
        if ($segments === []) {
            $index = $dir . DIRECTORY_SEPARATOR . 'index.php';
            return is_file($index) ? $index : null;
        }

        $head = $segments[0];
        $tail = array_slice($segments, 1);

        // 1. Static file match (leaf)
        if ($tail === []) {
            $staticFile = $dir . DIRECTORY_SEPARATOR . $head . '.php';
            if (is_file($staticFile)) {
                return $staticFile;
            }
        }

        // 2. Static directory match
        $staticDir = $dir . DIRECTORY_SEPARATOR . $head;
        if (is_dir($staticDir)) {
            $match = $this->matchSegments($staticDir, $tail, $params);
            if ($match !== null) {
                return $match;
            }
        }

        // 3. Dynamic [param] file or directory match
        $entries = scandir($dir) ?: [];
        foreach ($entries as $entry) {
            if (!preg_match('/^\[([a-zA-Z_][a-zA-Z0-9_]*)\](\.php)?$/', $entry, $m)) {
                continue;
            }

            $paramName = $m[1];
            $full = $dir . DIRECTORY_SEPARATOR . $entry;

            if (isset($m[2]) && $tail === [] && is_file($full)) {
                $params[$paramName] = $head;
                return $full;
            }

            if (!isset($m[2]) && is_dir($full)) {
                $subParams = $params;
                $subParams[$paramName] = $head;
                $match = $this->matchSegments($full, $tail, $subParams);
                if ($match !== null) {
                    $params = $subParams;
                    return $match;
                }
            }
        }

        return null;
    }
}
