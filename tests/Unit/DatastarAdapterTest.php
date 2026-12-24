<?php

declare(strict_types=1);

namespace Stardato\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Stardato\DatastarAdapter;
use Stardato\Response;

final class DatastarAdapterTest extends TestCase
{
    public function testTraceLogsPatchEventsWhenEnabled(): void
    {
        $log = $this->withErrorLog(function (): void {
            $adapter = new DatastarAdapter(trace: true);
            $this->captureStream($adapter->patchSignals(['x' => 1]));
            $this->captureStream($adapter->patchElements('<div id="x">hola</div>', ['selector' => '#x']));
        });

        $this->assertStringContainsString('[stardato-sse] patch-signals', $log);
        $this->assertStringContainsString('[stardato-sse] patch-elements selector=#x', $log);
    }

    public function testNoTraceIsLoggedWhenDisabled(): void
    {
        $log = $this->withErrorLog(function (): void {
            $adapter = new DatastarAdapter();
            $this->captureStream($adapter->patchSignals(['x' => 1]));
        });

        $this->assertStringNotContainsString('[stardato-sse]', $log);
    }

    /**
     * Runs $fn with error_log redirected to a temp file and returns its contents.
     */
    private function withErrorLog(callable $fn): string
    {
        $logFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'stardato-sse-trace-' . str_replace('.', '', uniqid('', true)) . '.log';
        $previousLog = ini_set('error_log', $logFile);
        $previousErrors = ini_set('log_errors', '1');

        try {
            $fn();
        } finally {
            ini_set('error_log', $previousLog === false ? '' : $previousLog);
            ini_set('log_errors', $previousErrors === false ? '0' : $previousErrors);
        }

        $contents = is_file($logFile) ? (string) file_get_contents($logFile) : '';
        if (is_file($logFile)) {
            unlink($logFile);
        }

        return $contents;
    }

    /**
     * Mirrors ApplicationTest::captureStream(): a sacrificial buffer
     * absorbs the SDK flush so the captured buffer keeps the full stream.
     */
    private function captureStream(Response $response): string
    {
        $level = ob_get_level();

        ob_start();
        ob_start();

        try {
            $response->send();
            ob_end_clean();

            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $e;
        }
    }
}
