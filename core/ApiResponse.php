<?php

declare(strict_types=1);

namespace Stardato;

// Value object for an outbound API call made by ApiClient (Fase 1, v2).
// HTTP error statuses (404, 422, ...) are regular responses, not
// exceptions; only transport-level failures produce status 0 with an
// error message, so pages can degrade gracefully instead of 500-ing.
final class ApiResponse
{
    /**
     * @param array<string, string> $headers Lowercase header names.
     */
    public function __construct(
        private readonly int $status,
        private readonly array $headers = [],
        private readonly string $body = '',
        private readonly ?string $error = null,
        private readonly ?float $elapsedMs = null,
    ) {}

    public function status(): int
    {
        return $this->status;
    }

    public function ok(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function failed(): bool
    {
        return !$this->ok();
    }

    public function error(): ?string
    {
        return $this->error;
    }

    /**
     * Wall-clock milliseconds spent on this request (including retries),
     * measured by ApiClient. Null when built manually.
     */
    public function elapsedMs(): ?float
    {
        return $this->elapsedMs;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    /**
     * Decoded JSON body (associative), or null when the body is not JSON.
     */
    public function json(): mixed
    {
        if (trim($this->body) === '') {
            return null;
        }

        $decoded = json_decode($this->body, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $decoded = $this->json();

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Validation errors in the shapes used by Laravel
     * (`{"errors": {"field": ["msg"]}}`) and ASP.NET Core ProblemDetails
     * (same `errors` dictionary), normalized to field => messages.
     *
     * @return array<string, list<string>>
     */
    public function validationErrors(): array
    {
        $errors = $this->data()['errors'] ?? null;

        if (!is_array($errors) || $errors === []) {
            return [];
        }

        // Flat list of messages: {"errors": ["msg", ...]}
        if (array_is_list($errors)) {
            $messages = $this->stringList($errors);

            return $messages === [] ? [] : ['_general' => $messages];
        }

        $result = [];
        foreach ($errors as $field => $messages) {
            $normalized = $this->stringList(is_array($messages) ? $messages : [$messages]);
            if ($normalized !== []) {
                $result[(string) $field] = $normalized;
            }
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    public function validationMessages(): array
    {
        $messages = [];
        foreach ($this->validationErrors() as $fieldMessages) {
            array_push($messages, ...$fieldMessages);
        }

        return $messages;
    }

    public function hasValidationErrors(): bool
    {
        return $this->validationErrors() !== [];
    }

    public function firstValidationError(): ?string
    {
        return $this->validationMessages()[0] ?? null;
    }

    /**
     * Datastar-ready signals mapping a 422 payload onto the client, e.g.
     * `$datastar->patchSignals($response->validationSignals())`.
     *
     * @return array<string, mixed>
     */
    public function validationSignals(string $prefix = 'api'): array
    {
        $data = $this->data();
        $message = $this->firstValidationError()
            ?? (is_string($data['message'] ?? null) ? $data['message'] : null)
            ?? (is_string($data['title'] ?? null) ? $data['title'] : null)
            ?? ($this->error ?? 'La petición a la API ha fallado.');

        return [
            $prefix . 'ErrorMessage' => $message,
            $prefix . 'FieldErrors' => $this->validationErrors(),
            $prefix . 'ValidationErrors' => $this->validationMessages(),
        ];
    }

    /**
     * @return list<string>
     */
    private function stringList(array $values): array
    {
        $result = [];
        foreach ($values as $value) {
            if (is_scalar($value) && (string) $value !== '') {
                $result[] = (string) $value;
            }
        }

        return $result;
    }
}
