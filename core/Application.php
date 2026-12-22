<?php

declare(strict_types=1);

namespace Stardato;

final class Application
{
    /** @var array<string, mixed> */
    private readonly array $config;

    public function __construct(private readonly string $basePath)
    {
        $configFile = $this->basePath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
        $this->config = is_file($configFile) ? (array) require $configFile : [];
    }

    public function run(): void
    {
        $request = Request::fromGlobals();
        $response = $this->handle($request);
        $response->send();
    }

    public function handle(Request $request): Response
    {
        $paths = $this->config['paths'] ?? [];
        $pagesDir = $this->basePath . DIRECTORY_SEPARATOR . ($paths['pages'] ?? 'pages');
        $layoutsDir = $this->basePath . DIRECTORY_SEPARATOR . ($paths['layouts'] ?? 'layouts');
        $componentsDir = $this->basePath . DIRECTORY_SEPARATOR . ($paths['components'] ?? 'components');

        $router = new Router($pagesDir);
        $renderer = new Renderer($layoutsDir, $componentsDir, $request->basePath());
        $datastar = new DatastarAdapter();

        try {
            $route = $router->resolve($request->path(), $request->method());
            $rendered = $renderer->renderPage($route['file'], [
                'request' => $request,
                'params' => $route['params'],
                'datastar' => $datastar,
            ]);

            if ($rendered['response'] instanceof Response) {
                return $rendered['response'];
            }

            if ($request->isSpaNavigation()) {
                return $datastar->patchElements(
                    '<main id="stardato-page">' . $rendered['html'] . '</main>',
                    ['selector' => '#stardato-page'],
                    200,
                    ['X-Stardato-Title' => rawurlencode($rendered['title'])],
                );
            }

            $fullHtml = $renderer->renderLayout('app', $rendered['html'], $rendered['title']);

            return new Response(content: $fullHtml, status: 200);
        } catch (HttpException $e) {
            return $this->errorResponse($e->statusCode(), $e->getMessage(), $request, $renderer, $e->headers());
        } catch (\Throwable $e) {
            $debug = (bool) ($this->config['debug'] ?? false);
            $msg = $debug ? $e->getMessage() : 'Internal Server Error';
            return $this->errorResponse(500, $msg, $request, $renderer);
        }
    }

    /**
     * @param array<string, string> $headers
     */
    private function errorResponse(int $status, string $message, Request $request, Renderer $renderer, array $headers = []): Response
    {
        $safeMsg = $renderer->escape($message ?: "Error $status");
        $body = "<section class=\"stardato-error\"><h1>$status</h1><p>$safeMsg</p><a href=\""
            . $renderer->escape($renderer->url('/'))
            . "\">Volver al inicio</a></section>";

        if ($request->isSpaNavigation()) {
            // errorResponse() does not receive the handle() adapter.
            return (new DatastarAdapter())->patchElements(
                '<main id="stardato-page">' . $body . '</main>',
                ['selector' => '#stardato-page'],
                $status,
                array_merge([
                    'X-Stardato-Title' => rawurlencode("Error $status — Stardato"),
                ], $headers),
            );
        }

        $html = $renderer->renderLayout('app', $body, "Error $status — Stardato");
        return new Response(
            content: $html,
            status: $status,
            headers: array_merge(['Content-Type' => 'text/html; charset=UTF-8'], $headers),
        );
    }
}
