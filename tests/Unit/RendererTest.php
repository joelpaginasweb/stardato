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
        $this->writeFixture($this->pagesDir . '/layout-page.php', <<<'PHP'
            <?php $setLayout('bare'); ?>Contenido
            PHP);
        $this->writeFixture($this->pagesDir . '/outer-layout.php', <<<'PHP'
            <outer><?= $slot ?></outer>
            PHP);
        $this->writeFixture($this->pagesDir . '/inner-layout.php', <<<'PHP'
            <inner><?= $slot ?></inner>
            PHP);
        $this->writeFixture($this->pagesDir . '/defer-page.php', <<<'PHP'
            <?= $defer('widget', static fn(): string => '<div id="widget">listo</div>', '<div id="widget">cargando</div>') ?>
            PHP);
        $this->writeFixture($this->pagesDir . '/defer-throwing-page.php', <<<'PHP'
            <?= $defer('widget', static function (): string { throw new RuntimeException('defer-secret'); }) ?>
            PHP);
        $this->writeFixture($this->pagesDir . '/vt-page.php', <<<'PHP'
            <div style="<?= $e($vtName('task/1 con espacios')) ?>">VT</div>
            PHP);
        $this->writeFixture($this->componentsDir . '/named-card.php', <<<'PHP'
            <article><header><?= $slots['header'] ?? '' ?></header><div><?= $slot ?></div><footer><?= $slots['footer'] ?? '' ?></footer></article>
            PHP);
        $this->writeFixture($this->componentsDir . '/defaults-card.php', <<<'PHP'
            <?php $props = $withDefaults(['title' => 'Sin título', 'level' => 'info']); ?>
            <h2><?= $e($props['title']) ?> (<?= $e($props['level']) ?>)</h2><?= $slot ?>
            PHP);
        $this->writeFixture($this->componentsDir . '/attrs-card.php', <<<'PHP'
            <div <?= $attrs(['class' => 'extra', 'id' => 'x', 'hidden' => false, 'data-note' => '<b>', 'onclick' => 'alert(1)', 'href' => 'javascript:alert(1)'], ['class' => 'base', 'title' => 'Título']) ?>>A</div>
            PHP);
        $this->writeFixture($this->pagesDir . '/json-page.php', <<<'PHP'
            <?= $jsonData('data-x', ['x' => '</script><script>alert(1)</script>']) ?>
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
        $this->assertNull($result['layout']);
    }

    public function testRenderPageCapturesSetLayout(): void
    {
        $result = $this->renderer->renderPage($this->pagesDir . '/layout-page.php');

        $this->assertSame('bare', $result['layout']);
        $this->assertSame('Contenido', $result['html']);
    }

    public function testRenderNestedLayoutsWrapsInnermostFirst(): void
    {
        $html = $this->renderer->renderNestedLayouts([
            $this->pagesDir . '/outer-layout.php',
            $this->pagesDir . '/inner-layout.php',
        ], 'Contenido', 'Titulo');

        $this->assertSame('<outer><inner>Contenido</inner></outer>', $html);
    }

    public function testDeferRendersPlaceholderAndResolvesInline(): void
    {
        $result = $this->renderer->renderPage($this->pagesDir . '/defer-page.php');

        $this->assertStringContainsString('cargando', $result['html']);
        $this->assertCount(1, $result['deferred']);
        $this->assertSame('widget', $result['deferred'][0]['id']);

        $resolved = $this->renderer->resolveDeferred($result['html'], $result['deferred']);
        $this->assertStringContainsString('<div id="widget">listo</div>', $resolved);
        $this->assertStringNotContainsString('cargando', $resolved);
    }

    public function testDeferProducerFailureDegradesToGenericErrorRegion(): void
    {
        $result = $this->renderer->renderPage($this->pagesDir . '/defer-throwing-page.php');
        $resolved = $this->renderer->resolveDeferred($result['html'], $result['deferred']);

        $this->assertStringContainsString('data-stardato-deferred-error', $resolved);
        $this->assertStringContainsString('Error al cargar el contenido.', $resolved);
        $this->assertStringNotContainsString('defer-secret', $resolved);
    }

    public function testVtNameSanitizesTransitionName(): void
    {
        $result = $this->renderer->renderPage($this->pagesDir . '/vt-page.php');

        $this->assertStringContainsString('view-transition-name: task-1-con-espacios', $result['html']);
    }

    public function testNamedSlotsRenderIntoSlotsAndDefault(): void
    {
        $html = $this->renderer->component('named-card', [], [
            'header' => static function (): void { echo 'Cabecera'; },
            'default' => 'Cuerpo',
            'footer' => 'Pie',
        ]);

        $this->assertSame('<article><header>Cabecera</header><div>Cuerpo</div><footer>Pie</footer></article>', $html);
    }

    public function testInvalidSlotNameThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->renderer->component('named-card', [], ['bad name' => 'x']);
    }

    public function testComponentDefaultsFromParamAndTemplateHelper(): void
    {
        $fromParam = $this->renderer->component('defaults-card', [], 'Cuerpo', ['title' => 'Desde parámetro']);
        $this->assertStringContainsString('Desde parámetro (info)', $fromParam);

        $fromTemplate = $this->renderer->component('defaults-card', ['level' => 'warn'], 'Cuerpo');
        $this->assertStringContainsString('Sin título (warn)', $fromTemplate);
    }

    public function testMergeAttributesMergesClassesEscapesAndDropsDangerous(): void
    {
        $html = $this->renderer->component('attrs-card');
        $this->assertStringContainsString('class="base extra"', $html);
        $this->assertStringContainsString('id="x"', $html);
        $this->assertStringContainsString('title="Título"', $html);
        $this->assertStringContainsString('data-note="&lt;b&gt;"', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('hidden', $html);

        $direct = $this->renderer->mergeAttributes(
            ['disabled' => true, 'value' => '0', 'style' => 'color:red'],
            ['style' => 'margin:0'],
        );
        $this->assertSame('style="margin:0; color:red" disabled value="0"', $direct);
    }

    public function testJsonDataEscapesScriptBreakout(): void
    {
        $result = $this->renderer->renderPage($this->pagesDir . '/json-page.php');
        $html = $result['html'];

        $this->assertStringContainsString('<script type="application/json" id="data-x">', $html);
        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
        $this->assertStringContainsString('\u003C\/script\u003E', $html);
    }

    public function testAssetManifestResolvesHashedFilesWithFallback(): void
    {
        $manifestPath = $this->baseDir . DIRECTORY_SEPARATOR . 'manifest.json';
        file_put_contents($manifestPath, (string) json_encode([
            'assets/site.css' => ['file' => 'assets/site-abc123.css', 'css' => ['assets/site-def456.css']],
            'src/main.js' => ['file' => 'assets/main-xyz789.js'],
        ]));

        $renderer = new Renderer($this->layoutsDir, $this->componentsDir, '', $manifestPath);

        $this->assertSame('/assets/site-abc123.css', $renderer->asset('assets/site.css'));
        $this->assertSame('/assets/site-abc123.css', $renderer->asset('/assets/site.css'));
        $this->assertSame('/assets/main-xyz789.js', $renderer->asset('src/main.js'));
        $this->assertSame('/assets/missing.css', $renderer->asset('assets/missing.css'));
        $this->assertSame(
            '<link rel="stylesheet" href="/assets/site-def456.css">',
            $renderer->assetCss('assets/site.css'),
        );
    }

    public function testCspNonceIsAppliedToEmittedScriptsWhenConfigured(): void
    {
        $withNonce = new Renderer($this->layoutsDir, $this->componentsDir, '', null, 'nonce-abc-123');

        $this->assertStringContainsString('nonce="nonce-abc-123"', $withNonce->jsonData('data-x', ['a' => 1]));
        $this->assertStringContainsString('nonce="nonce-abc-123"', $withNonce->importMap(['x' => '/x.js']));
        $this->assertSame(' nonce="nonce-abc-123"', $withNonce->nonceAttribute());

        $without = new Renderer($this->layoutsDir, $this->componentsDir);
        $this->assertStringNotContainsString('nonce=', $without->jsonData('data-x', ['a' => 1]));
        $this->assertSame('', $without->nonceAttribute());
    }

    public function testImportMapRendersEscapedJson(): void
    {
        $html = $this->renderer->importMap([
            'datastar' => 'https://cdn.example/datastar.js',
            'bad' => '',
        ]);

        $this->assertStringContainsString('<script type="importmap">', $html);
        $this->assertStringContainsString('"datastar":"https:\/\/cdn.example\/datastar.js"', $html);
        $this->assertStringNotContainsString('"bad"', $html);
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
