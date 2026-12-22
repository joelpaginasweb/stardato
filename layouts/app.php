<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="stardato-base" content="<?= $e($basePath) ?>">
    <title><?= $e($title ?? 'Stardato App') ?></title>
    <link rel="stylesheet" href="<?= $e($url('/assets/app.css')) ?>">
    <script type="module" src="https://cdn.jsdelivr.net/gh/starfederation/datastar@v1.0.5/bundles/datastar.js"></script>
    <script type="module" src="<?= $e($url('/assets/stardato-pad.js')) ?>"></script>
    <script type="module" src="<?= $e($url('/assets/navigation.js')) ?>"></script>
</head>
<body>
    <div id="stardato-app">
        <header class="site-header">
            <?= $component('navigation/navbar') ?>
        </header>

        <main id="stardato-page">
            <?= $slot ?>
        </main>

        <footer class="site-footer">
            <p>Stardato Hypermedia SPA Prototype · PHP + Datastar + Native Web Components</p>
        </footer>
    </div>
</body>
</html>
