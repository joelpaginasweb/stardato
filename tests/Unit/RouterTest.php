<?php

declare(strict_types=1);

namespace Stardato\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stardato\HttpException;
use Stardato\Router;

final class RouterTest extends TestCase
{
    private string $pagesDir;
    private Router $router;

    protected function setUp(): void
    {
        $this->pagesDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'stardato-router-' . str_replace('.', '', uniqid('', true));

        $this->writePage('index.php');
        $this->writePage('about.php');
        $this->writePage('[slug].php');
        $this->writePage('_layout.php');
        $this->writePage('products/[id].php');
        $this->writePage('users/[id]/posts/[postId].php');
        $this->writePage('docs/[page].php');
        $this->writePage('docs/[...slug].php');
        $this->writePage('docs/_layout.php');
        $this->writePage('docs/nested/_layout.php');
        $this->writePage('docs/nested/page.php');
        $this->writePage('(shop)/index.php');
        $this->writePage('(shop)/cart.php');

        $this->router = new Router($this->pagesDir);
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->pagesDir);
    }

    public function testRootResolvesIndex(): void
    {
        $route = $this->router->resolve('/');

        $this->assertStringEndsWith('index.php', $this->normalize($route['file']));
        $this->assertSame([], $route['params']);
    }

    public function testStaticFileHasPriorityOverDynamicParam(): void
    {
        $route = $this->router->resolve('/about');

        $this->assertStringEndsWith('about.php', $this->normalize($route['file']));
        $this->assertSame([], $route['params']);
    }

    public function testDynamicParam(): void
    {
        $route = $this->router->resolve('/hello-world');

        $this->assertStringEndsWith('[slug].php', $this->normalize($route['file']));
        $this->assertSame(['slug' => 'hello-world'], $route['params']);
    }

    public function testNestedDynamicParam(): void
    {
        $route = $this->router->resolve('/products/42');

        $this->assertStringEndsWith('products/[id].php', $this->normalize($route['file']));
        $this->assertSame(['id' => '42'], $route['params']);
    }

    public function testMultipleDynamicParams(): void
    {
        $route = $this->router->resolve('/users/7/posts/99');

        $this->assertStringEndsWith('users/[id]/posts/[postId].php', $this->normalize($route['file']));
        $this->assertSame(['id' => '7', 'postId' => '99'], $route['params']);
    }

    public function testTraversalIsNotFound(): void
    {
        try {
            $this->router->resolve('/products/../../secret');
            $this->fail('Expected HttpException 404 for traversal path.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->statusCode());
        }
    }

    public function testMissingPageIsNotFound(): void
    {
        try {
            $this->router->resolve('/missing/deep-page');
            $this->fail('Expected HttpException 404 for missing page.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->statusCode());
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsupportedMethodProvider(): array
    {
        return [
            'HEAD' => ['HEAD'],
            'OPTIONS' => ['OPTIONS'],
        ];
    }

    #[DataProvider('unsupportedMethodProvider')]
    public function testUnsupportedMethodOnExistingRouteIs405WithAllowHeader(string $method): void
    {
        try {
            $this->router->resolve('/about', $method);
            $this->fail("Expected HttpException 405 for method $method.");
        } catch (HttpException $e) {
            $this->assertSame(405, $e->statusCode());
            $this->assertSame(['Allow' => 'GET, POST, PUT, PATCH, DELETE'], $e->headers());
        }
    }

    public function testCatchAllMatchesRemainingSegments(): void
    {
        $route = $this->router->resolve('/docs/guia/instalacion/linux');

        $this->assertStringEndsWith('docs/[...slug].php', $this->normalize($route['file']));
        $this->assertSame(['slug' => 'guia/instalacion/linux'], $route['params']);
    }

    public function testDynamicParamWinsOverCatchAllForSingleSegment(): void
    {
        $route = $this->router->resolve('/docs/intro');

        $this->assertStringEndsWith('docs/[page].php', $this->normalize($route['file']));
        $this->assertSame(['page' => 'intro'], $route['params']);
    }

    public function testRouteGroupIsTransparentInUrl(): void
    {
        $route = $this->router->resolve('/cart');

        $this->assertStringEndsWith('(shop)/cart.php', $this->normalize($route['file']));
        $this->assertSame([], $route['params']);
    }

    public function testRootIndexWinsOverRouteGroupIndex(): void
    {
        $route = $this->router->resolve('/');

        $this->assertStringEndsWith('/index.php', $this->normalize($route['file']));
        $this->assertStringNotContainsString('(shop)', $this->normalize($route['file']));
    }

    public function testLayoutChainIsOutermostFirst(): void
    {
        $route = $this->router->resolve('/docs/nested/page');
        $ds = DIRECTORY_SEPARATOR;

        $this->assertSame([
            $this->pagesDir . $ds . '_layout.php',
            $this->pagesDir . $ds . 'docs' . $ds . '_layout.php',
            $this->pagesDir . $ds . 'docs' . $ds . 'nested' . $ds . '_layout.php',
        ], $route['layouts']);
    }

    public function testRootRouteHasRootLayoutOnly(): void
    {
        $route = $this->router->resolve('/');

        $this->assertSame(
            [$this->pagesDir . DIRECTORY_SEPARATOR . '_layout.php'],
            $route['layouts'],
        );
    }

    public function testNotFoundTakesPriorityOverMethodNotAllowed(): void
    {
        try {
            $this->router->resolve('/missing/deep-page', 'DELETE');
            $this->fail('Expected HttpException 404 before 405.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->statusCode());
            $this->assertSame([], $e->headers());
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function supportedMethodProvider(): array
    {
        return [
            'GET' => ['GET'],
            'POST' => ['POST'],
            'PUT' => ['PUT'],
            'PATCH' => ['PATCH'],
            'DELETE' => ['DELETE'],
            'default GET' => [''],
        ];
    }

    #[DataProvider('supportedMethodProvider')]
    public function testSupportedMethodsResolveExistingRoute(string $method): void
    {
        // '' exercises the default parameter value by omission in practice:
        // resolve() defaults to GET when no method is passed by callers.
        $route = $method === ''
            ? $this->router->resolve('/about')
            : $this->router->resolve('/about', $method);

        $this->assertStringEndsWith('about.php', $this->normalize($route['file']));
    }

    private function writePage(string $relative): void
    {
        $file = $this->pagesDir . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $dir = dirname($file);

        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents($file, "<?php // test fixture\n");
    }

    private function normalize(string $path): string
    {
        return str_replace('\\', '/', $path);
    }

    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $entries = scandir($dir) ?: [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
    }
}
