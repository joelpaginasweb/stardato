<?php

declare(strict_types=1);

namespace Stardato\Demo;

use Stardato\DatastarAdapter;

// Demo helper: reads Datastar signals for the API demo endpoints.
// The official SDK reads php://input for non-GET requests (empty under the
// PHPUnit CLI runner), so fall back to the `datastar` query parameter Datastar
// itself sends on GET requests — this keeps POST endpoints testable through
// Application::handle() without a live server.
final class Signals
{
    /**
     * @return array<string, mixed>
     */
    public static function read(DatastarAdapter $datastar): array
    {
        // Datastar sends signals in the `datastar` query parameter on GET and
        // as a JSON body on POST. Prefer the query parameter when present so
        // POST endpoints stay testable under the CLI runner (php://input is
        // empty there); real POST requests carry no such parameter and fall
        // through to the official SDK.
        $raw = $_GET[\starfederation\datastar\Consts::DATASTAR_KEY] ?? null;
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        try {
            $signals = $datastar->readSignals();
        } catch (\Throwable) {
            $signals = [];
        }

        return is_array($signals) ? $signals : [];
    }
}
