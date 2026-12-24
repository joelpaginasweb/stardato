<div class="docs-layout" data-docs-layout>
    <nav class="docs-nav" aria-label="Documentación">
        <a href="<?= $e($url('/docs/getting-started')) ?>">Primeros pasos</a>
        <a href="<?= $e($url('/docs/api-reference')) ?>">Referencia de API</a>
    </nav>
    <div class="docs-body">
        <?= $slot ?>
    </div>
</div>
