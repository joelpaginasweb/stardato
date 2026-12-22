<?php

declare(strict_types=1);

namespace Stardato;

use Closure;

final class Renderer
{
    public function __construct(
        private readonly string $layoutsDir,
        private readonly string $componentsDir,
        private readonly string $basePath = '',
    ) {}

    /**
     * Executes a page file in an isolated scope and returns its rendered HTML and metadata.
     *
     * @param array<string, mixed> $context
     * @return array{html: string, title: string, response: ?Response}
     */
    public function renderPage(string $file, array $context = []): array
    {
        $title = 'Stardato App';
        $page = (function (string $__file, array $__ctx) use (&$title): mixed {
            $request = $__ctx['request'] ?? null;
            $params = $__ctx['params'] ?? [];
            $datastar = $__ctx['datastar'] ?? null;

            $e = fn(mixed $val): string => $this->escape($val);
            $url = fn(string $path): string => $this->url($path);
            $component = fn(string $name, array $props = [], string|Closure $slot = ''): string => $this->component($name, $props, $slot);
            $setTitle = static function (string $newTitle) use (&$title): void {
                $title = $newTitle;
            };

            $level = ob_get_level();
            ob_start();
            try {
                $result = require $__file;
                $html = (string) ob_get_clean();
            } finally {
                while (ob_get_level() > $level) {
                    ob_end_clean();
                }
            }

            return $result instanceof Response ? $result : $html;
        })($file, $context);

        if ($page instanceof Response) {
            return ['html' => '', 'title' => $title, 'response' => $page];
        }

        return ['html' => (string) $page, 'title' => $title, 'response' => null];
    }

    public function renderLayout(string $layoutName, string $slot, string $title): string
    {
        $file = $this->resolveSafe($this->layoutsDir, $layoutName . '.php');
        if ($file === null) {
            return $slot;
        }

        return (function (string $__file, string $slot, string $title): string {
            $basePath = $this->basePath;
            $e = fn(mixed $val): string => $this->escape($val);
            $url = fn(string $path): string => $this->url($path);
            $component = fn(string $name, array $props = [], string|Closure $slot = ''): string => $this->component($name, $props, $slot);

            $level = ob_get_level();
            ob_start();
            try {
                require $__file;
                $html = (string) ob_get_clean();
            } finally {
                while (ob_get_level() > $level) {
                    ob_end_clean();
                }
            }

            return $html;
        })($file, $slot, $title);
    }

    /**
     * Renders a PHP UI component with props and slot in an isolated scope.
     *
     * @param array<string, mixed> $props
     */
    public function component(string $name, array $props = [], string|Closure $slot = ''): string
    {
        $file = $this->resolveSafe($this->componentsDir, $name . '.php');
        if ($file === null) {
            throw new HttpException(500, "Component not found: $name");
        }

        if ($slot instanceof Closure) {
            $level = ob_get_level();
            ob_start();
            try {
                $slot();
                $slotContent = (string) ob_get_clean();
            } finally {
                while (ob_get_level() > $level) {
                    ob_end_clean();
                }
            }
        } else {
            $slotContent = $slot;
        }

        return (function (string $__file, array $props, string $slot): string {
            $e = fn(mixed $val): string => $this->escape($val);
            $url = fn(string $path): string => $this->url($path);
            $component = fn(string $n, array $p = [], string|Closure $s = ''): string => $this->component($n, $p, $s);

            $level = ob_get_level();
            ob_start();
            try {
                require $__file;
                $html = (string) ob_get_clean();
            } finally {
                while (ob_get_level() > $level) {
                    ob_end_clean();
                }
            }

            return $html;
        })($file, $props, $slotContent);
    }

    public function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function url(string $path): string
    {
        return $this->basePath . '/' . ltrim($path, '/');
    }

    private function resolveSafe(string $baseDir, string $relative): ?string
    {
        if (str_contains($relative, '..') || str_contains($relative, "\0")) {
            return null;
        }

        $realBase = realpath($baseDir);
        if ($realBase === false) {
            return null;
        }

        $full = realpath($realBase . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
        if ($full === false || !str_starts_with($full, $realBase) || !is_file($full)) {
            return null;
        }

        return $full;
    }
}
