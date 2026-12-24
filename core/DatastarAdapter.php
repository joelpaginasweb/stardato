<?php

declare(strict_types=1);

namespace Stardato;

use starfederation\datastar\Consts;
use starfederation\datastar\ServerSentEventGenerator;

final class DatastarAdapter
{
    public function __construct(private readonly bool $trace = false) {}
    /**
     * Reads incoming Datastar signals safely.
     *
     * @return array<string, mixed>
     */
    public function readSignals(): array
    {
        if (
            in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'DELETE'], true)
            && !isset($_GET[Consts::DATASTAR_KEY])
        ) {
            return [];
        }

        return ServerSentEventGenerator::readSignals();
    }

    /**
     * Builds an SSE Response using the official Datastar PHP SDK.
     *
     * @param callable(ServerSentEventGenerator): void $callback
     * @param array<string, string|list<string>> $headers Extra headers merged over the SSE defaults.
     */
    public function sse(callable $callback, int $status = 200, array $headers = []): Response
    {
        return new Response(
            content: '',
            status: $status,
            headers: array_merge(ServerSentEventGenerator::headers(), ['Vary' => 'X-Stardato-Navigation'], $headers),
            stream: static function () use ($callback): void {
                $sse = new ServerSentEventGenerator();
                $callback($sse);
            },
        );
    }

    /**
     * Convenience helper for patching a single HTML fragment via SSE.
     *
     * @param array<string, mixed> $options
     * @param array<string, string|list<string>> $headers
     */
    public function patchElements(string $html, array $options = [], int $status = 200, array $headers = []): Response
    {
        if ($this->trace) {
            error_log('[stardato-sse] patch-elements' . (isset($options['selector']) ? ' selector=' . $options['selector'] : ''));
        }

        return $this->sse(static function (ServerSentEventGenerator $sse) use ($html, $options): void {
            $sse->patchElements($html, $options);
        }, $status, $headers);
    }

    /**
     * Convenience helper for patching signals via SSE.
     *
     * @param array<string, mixed>|string $signals
     */
    public function patchSignals(array|string $signals, array $options = []): Response
    {
        if ($this->trace) {
            error_log('[stardato-sse] patch-signals');
        }

        return $this->sse(static function (ServerSentEventGenerator $sse) use ($signals, $options): void {
            $sse->patchSignals($signals, $options);
        });
    }
}
