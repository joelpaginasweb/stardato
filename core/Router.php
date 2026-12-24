<?php

declare(strict_types=1);

namespace Stardato;

final class Router
{
    /** @var list<string> */
    private const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * Page files that are framework conventions, never direct routes:
     * `_layout.php` wrappers and the custom error pages.
     *
     * @var list<string>
     */
    private const RESERVED = ['_layout', '404', '500'];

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
     * Routing conventions (Fase 2, v2): static files/dirs win over
     * `[param]` segments, which win over `[...catchAll].php` files (the
     * param receives the remaining path joined with `/`). Directories
     * named `(group)` are transparent route groups: they organize files
     * without consuming a URL segment.
     *
     * @return array{file: string, params: array<string, string>, layouts: list<string>}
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
        if ($realFile === false || !str_starts_with($realFile, $this->pagesDir . DIRECTORY_SEPARATOR)) {
            throw new HttpException(404, 'Not Found');
        }

        if (!in_array(strtoupper($method), self::METHODS, true)) {
            throw new HttpException(405, 'Method Not Allowed', ['Allow' => implode(', ', self::METHODS)]);
        }

        return ['file' => $realFile, 'params' => $params, 'layouts' => $this->layoutChain($realFile)];
    }

    /**
     * `_layout.php` files from the pages root down to the matched page's
     * directory, outermost first (Fase 2 nested layouts). Route-group and
     * dynamic directories on the file's path participate naturally.
     *
     * @return list<string>
     */
    public function layoutChain(string $file): array
    {
        $dir = dirname($file);
        $parts = [];

        while ($dir !== $this->pagesDir) {
            $parts[] = basename($dir);
            $parent = dirname($dir);
            if ($parent === $dir) {
                break;
            }
            $dir = $parent;
        }

        $chain = [];
        $current = $this->pagesDir;
        $candidates = [null, ...array_reverse($parts)];

        foreach ($candidates as $part) {
            if ($part !== null) {
                $current .= DIRECTORY_SEPARATOR . $part;
            }

            $layout = $current . DIRECTORY_SEPARATOR . '_layout.php';
            if (is_file($layout)) {
                $chain[] = $layout;
            }
        }

        return $chain;
    }

    /**
     * @param string[] $segments
     * @param array<string, string> $params
     */
    private function matchSegments(string $dir, array $segments, array &$params): ?string
    {
        if ($segments === []) {
            $index = $dir . DIRECTORY_SEPARATOR . 'index.php';
            if (is_file($index)) {
                return $index;
            }

            return $this->matchInGroups($dir, [], $params);
        }

        $head = $segments[0];
        $tail = array_slice($segments, 1);

        // 1. Static file match (leaf); _layout/404/500 are conventions, not routes
        if ($tail === [] && !in_array($head, self::RESERVED, true)) {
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

        // 3. Route groups `(name)/`: transparent, consume no segment
        $match = $this->matchInGroups($dir, $segments, $params);
        if ($match !== null) {
            return $match;
        }

        // 4. Dynamic [param] file or directory match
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

        // 5. Catch-all [...param].php file: lowest priority, eats the rest
        foreach ($entries as $entry) {
            if (!preg_match('/^\[\.\.\.([a-zA-Z_][a-zA-Z0-9_]*)\]\.php$/', $entry, $m)) {
                continue;
            }

            $full = $dir . DIRECTORY_SEPARATOR . $entry;
            if (is_file($full)) {
                $params[$m[1]] = implode('/', $segments);

                return $full;
            }
        }

        return null;
    }

    /**
     * Tries each `(group)` subdirectory without consuming URL segments.
     *
     * @param string[] $segments
     * @param array<string, string> $params
     */
    private function matchInGroups(string $dir, array $segments, array &$params): ?string
    {
        foreach (scandir($dir) ?: [] as $entry) {
            if (!preg_match('/^\([^)]+\)$/', $entry)) {
                continue;
            }

            $groupDir = $dir . DIRECTORY_SEPARATOR . $entry;
            if (!is_dir($groupDir)) {
                continue;
            }

            $subParams = $params;
            $match = $this->matchSegments($groupDir, $segments, $subParams);
            if ($match !== null) {
                $params = $subParams;

                return $match;
            }
        }

        return null;
    }
}
