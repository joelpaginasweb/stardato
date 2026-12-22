<?php

declare(strict_types=1);

namespace Stardato\Tests\Feature;

use PHPUnit\Framework\TestCase;
use Stardato\Application;
use Stardato\Request;
use Stardato\Response;

final class ApplicationTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
    }

    public function testFullDocumentOnDirectLoad(): void
    {
        $response = $this->app->handle($this->request('GET', '/'));

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('<!DOCTYPE html>', $response->content());
        $this->assertStringContainsString('id="stardato-app"', $response->content());
        $this->assertStringContainsString('id="stardato-page"', $response->content());
        $this->assertStringContainsString('Stardato Hypermedia SPA', $response->content());
    }

    public function testSpaNavigationReturnsDatastarPatchElementsAndTitleHeader(): void
    {
        $response = $this->app->handle($this->request('GET', '/', spa: true));

        $this->assertSame(200, $response->status());

        $headers = $response->headers();
        $this->assertSame('text/event-stream', $headers['Content-Type'] ?? null);
        $this->assertArrayHasKey('X-Stardato-Title', $headers);
        $this->assertSame('Inicio — Stardato SPA', rawurldecode($headers['X-Stardato-Title']));

        $output = $this->captureStream($response);

        $this->assertStringContainsString('event: datastar-patch-elements', $output);
        $this->assertStringContainsString('data: selector #stardato-page', $output);
        $this->assertStringContainsString('<main id="stardato-page">', $output);
        $this->assertStringContainsString('Stardato Hypermedia SPA', $output);
        $this->assertStringNotContainsString('<!DOCTYPE html>', $output);
        $this->assertStringNotContainsString('id="stardato-app"', $output);
    }

    public function testNotFoundFullDocument(): void
    {
        $response = $this->app->handle($this->request('GET', '/definitely-missing'));

        $this->assertSame(404, $response->status());
        $this->assertStringContainsString('<!DOCTYPE html>', $response->content());
        $this->assertStringContainsString('404', $response->content());
    }

    public function testNotFoundSpaReturnsDatastarPatchElements(): void
    {
        $response = $this->app->handle($this->request('GET', '/definitely-missing', spa: true));

        $this->assertSame(404, $response->status());

        $headers = $response->headers();
        $this->assertSame('text/event-stream', $headers['Content-Type'] ?? null);
        $this->assertArrayHasKey('X-Stardato-Title', $headers);
        $this->assertStringContainsString('Error 404', rawurldecode($headers['X-Stardato-Title']));

        $output = $this->captureStream($response);

        $this->assertStringContainsString('event: datastar-patch-elements', $output);
        $this->assertStringContainsString('<main id="stardato-page">', $output);
        $this->assertStringContainsString('stardato-error', $output);
        $this->assertStringContainsString('404', $output);
        $this->assertStringNotContainsString('<!DOCTYPE html>', $output);
        $this->assertStringNotContainsString('id="stardato-app"', $output);
    }

    public function testMethodNotAllowedFullDocumentHasAllowHeader(): void
    {
        $response = $this->app->handle($this->request('PUT', '/about'));

        $this->assertSame(405, $response->status());
        $this->assertStringContainsString('405', $response->content());
        $this->assertSame('GET, POST', $response->headers()['Allow'] ?? null);
    }

    public function testMethodNotAllowedSpaReturnsDatastarPatchElementsWithAllowAndTitleHeaders(): void
    {
        $response = $this->app->handle($this->request('DELETE', '/about', spa: true));

        $this->assertSame(405, $response->status());

        $headers = $response->headers();
        $this->assertSame('text/event-stream', $headers['Content-Type'] ?? null);
        $this->assertSame('GET, POST', $headers['Allow'] ?? null);
        $this->assertArrayHasKey('X-Stardato-Title', $headers);
        $this->assertStringContainsString('Error 405', rawurldecode($headers['X-Stardato-Title']));

        $output = $this->captureStream($response);

        $this->assertStringContainsString('event: datastar-patch-elements', $output);
        $this->assertStringContainsString('<main id="stardato-page">', $output);
        $this->assertStringContainsString('405', $output);
        $this->assertStringNotContainsString('<!DOCTYPE html>', $output);
        $this->assertStringNotContainsString('id="stardato-app"', $output);
    }

    public function testPostIsAllowedOnExistingRoute(): void
    {
        $response = $this->app->handle($this->request('POST', '/about'));

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('Acerca de Stardato', $response->content());
    }

    public function testServerPingSsePatchesElementsAndSignals(): void
    {
        $previousMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $previousGet = $_GET;

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_GET['datastar'] = json_encode(['count' => 7]);

        try {
            $response = $this->app->handle(
                $this->request('GET', '/api/server-ping', query: ['datastar' => json_encode(['count' => 7])]),
            );

            $this->assertSame(200, $response->status());
            $this->assertSame('text/event-stream', $response->headers()['Content-Type'] ?? null);

            $output = $this->captureStream($response);
        } finally {
            if ($previousMethod === null) {
                unset($_SERVER['REQUEST_METHOD']);
            } else {
                $_SERVER['REQUEST_METHOD'] = $previousMethod;
            }
            $_GET = $previousGet;
        }

        $this->assertStringContainsString('event: datastar-patch-elements', $output);
        $this->assertStringContainsString('id="server-output"', $output);
        $this->assertStringContainsString('Nuevo count: <strong>8</strong>', $output);
        $this->assertStringContainsString('event: datastar-patch-signals', $output);
        $this->assertStringContainsString('data: signals {"count":8}', $output);
    }

    /**
     * @param array<string, mixed> $query
     */
    private function request(string $method, string $path, bool $spa = false, array $query = []): Request
    {
        return new Request(
            method: $method,
            path: $path,
            basePath: '',
            query: $query,
            input: [],
            headers: $spa ? ['x-stardato-navigation' => '1'] : [],
        );
    }

    /**
     * The Datastar SDK echoes each SSE event and flushes the top output
     * buffer. A sacrificial top buffer absorbs that flush so the captured
     * buffer below it keeps the full stream for assertions.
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
