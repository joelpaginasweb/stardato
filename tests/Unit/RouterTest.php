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
        $this->writePage('products/[id].php');
        $this->writePage('users/[id]/posts/[postId].php');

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
            'PUT' => ['PUT'],
            'PATCH' => ['PATCH'],
            'DELETE' => ['DELETE'],
            'HEAD' => ['HEAD'],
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
            $this->assertSame(['Allow' => 'GET, POST'], $e->headers());
        }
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
