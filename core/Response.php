<?php

declare(strict_types=1);

namespace Stardato;

use Closure;

final class Response
{
    /**
     * @param array<string, string|list<string>> $headers Multi-value headers
     *        (notably several `Set-Cookie` lines) are given as a list.
     */
    public function __construct(
        private readonly string $content = '',
        private readonly int $status = 200,
        private array $headers = ['Content-Type' => 'text/html; charset=UTF-8'],
        private readonly ?Closure $stream = null,
    ) {}

    public function status(): int
    {
        return $this->status;
    }

    /**
     * @return array<string, string|list<string>>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * Copy with $headers merged over the current ones (per-name replace),
     * preserving content, status and any streaming closure. Application
     * uses it to relay API `Set-Cookie` values onto responses a page has
     * already built (including SSE streams from DatastarAdapter).
     *
     * @param array<string, string|list<string>> $headers
     */
    public function withHeaders(array $headers): self
    {
        $clone = clone $this;
        $clone->headers = array_merge($this->headers, $headers);

        return $clone;
    }

    public function content(): string
    {
        return $this->content;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                $values = is_array($value) ? $value : [$value];
                foreach ($values as $single) {
                    // Multi-value headers (e.g. Set-Cookie) must be sent as
                    // separate lines; `replace` would keep only the last.
                    header("$name: $single", !is_array($value));
                }
            }
        }

        if ($this->stream !== null) {
            ($this->stream)();
            return;
        }

        echo $this->content;
    }
}
