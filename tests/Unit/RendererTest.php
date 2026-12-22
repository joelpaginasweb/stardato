<?php

declare(strict_types=1);

namespace Stardato\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Stardato\Renderer;

final class RendererTest extends TestCase
{
    private string $baseDir;
    private string $layoutsDir;
    private string $componentsDir;
    private string $pagesDir;
    private Renderer $renderer;

    protected function setUp(): void
    {
        $this->baseDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'stardato-renderer-' . str_replace('.', '', uniqid('', true));
        $this->layoutsDir = $this->baseDir . DIRECTORY_SEPARATOR . 'layouts';
        $this->componentsDir = $this->baseDir . DIRECTORY_SEPARATOR . 'components';
        $this->pagesDir = $this->baseDir . DIRECTORY_SEPARATOR . 'pages';

        foreach ([$this->layoutsDir, $this->componentsDir, $this->pagesDir] as $dir) {
            mkdir($dir, 0777, true);
        }

        $this->writeFixture($this->pagesDir . '/ok-page.php', <<<'PHP'
            <?php $setTitle('Hola'); ?>Hola <?= $e('<b>negrita</b>') ?>
            PHP);
        $this->writeFixture($this->pagesDir . '/throwing-page.php', <<<'PHP'
            <?php echo 'partial page'; throw new RuntimeException('boom page');
            PHP);

        $this->writeFixture($this->layoutsDir . '/app.php', <<<'PHP'
            <html><head><title><?= $e($title) ?></title></head><body><?= $slot ?></body></html>
            PHP);
        $this->writeFixture($this->layoutsDir . '/throwing.php', <<<'PHP'
            partial layout <?php throw new RuntimeException('boom layout');
            PHP);

        $this->writeFixture($this->componentsDir . '/greeting.php', <<<'PHP'
            <h2><?= $e($props['title'] ?? '') ?></h2><div><?= $slot ?></div>
            PHP);
        $this->writeFixture($this->componentsDir . '/throwing.php', <<<'PHP'
            partial component <?php throw new RuntimeException('boom component');
            PHP);

        $this->renderer = new Renderer($this->layoutsDir, $this->componentsDir);
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->baseDir);
    }

    public function testRenderPageReturnsHtmlTitleAndEscapesOutput(): void
    {
        $result = $this->renderer->renderPage($this->pagesDir . '/ok-page.php');

        $this->assertSame('Hola', $result['title']);
        $this->assertStringContainsString('Hola &lt;b&gt;negrita&lt;/b&gt;', $result['html']);
        $this->assertNull($result['response']);
    }

    public function testRenderPageRestoresBufferLevelOnException(): void
    {
        $level = ob_get_level();

        try {
            $this->renderer->renderPage($this->pagesDir . '/throwing-page.php');
            $this->fail('Expected RuntimeException from throwing page.');
        } catch (RuntimeException $e) {
            $this->assertSame('boom page', $e->getMessage());
        }

        $this->assertSame($level, ob_get_level());
    }

    public function testRenderLayoutRendersTitleAndSlot(): void
    {
        $html = $this->renderer->renderLayout('app', '<p>contenido</p>', 'Mi título');

        $this->assertStringContainsString('<title>Mi título</title>', $html);
        $this->assertStringContainsString('<p>contenido</p>', $html);
    }

    public function testRenderLayoutRestoresBufferLevelOnException(): void
    {
        $level = ob_get_level();

        try {
            $this->renderer->renderLayout('throwing', 'slot', 'Título');
            $this->fail('Expected RuntimeException from throwing layout.');
        } catch (RuntimeException $e) {
            $this->assertSame('boom layout', $e->getMessage());
        }

        $this->assertSame($level, ob_get_level());
    }

    public function testComponentRendersPropsSlotClosureAndEscapesProps(): void
    {
        $html = $this->renderer->component('greeting', ['title' => '<script>x</script>'], function (): void {
            echo '<p>slot</p>';
        });

        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $html);
        $this->assertStringContainsString('<p>slot</p>', $html);
    }

    public function testComponentSlotExceptionRestoresBufferLevel(): void
    {
        $level = ob_get_level();

        try {
            $this->renderer->component('greeting', ['title' => 'Hola'], function (): void {
                echo 'partial slot';
                throw new RuntimeException('boom slot');
            });
            $this->fail('Expected RuntimeException from throwing slot.');
        } catch (RuntimeException $e) {
            $this->assertSame('boom slot', $e->getMessage());
        }

        $this->assertSame($level, ob_get_level());
    }

    public function testComponentBodyExceptionRestoresBufferLevel(): void
    {
        $level = ob_get_level();

        try {
            $this->renderer->component('throwing');
            $this->fail('Expected RuntimeException from throwing component.');
        } catch (RuntimeException $e) {
            $this->assertSame('boom component', $e->getMessage());
        }

        $this->assertSame($level, ob_get_level());
    }

    public function testEscapeUsesHtmlspecialcharsQuotesAndUtf8(): void
    {
        $this->assertSame(
            '&lt;a href=&quot;x&quot;&gt;&#039;&lt;/a&gt;',
            $this->renderer->escape("<a href=\"x\">'</a>"),
        );
    }

    private function writeFixture(string $file, string $contents): void
    {
        $dir = dirname($file);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents($file, $contents);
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
