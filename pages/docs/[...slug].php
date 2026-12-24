<?php
$slug = (string) ($params['slug'] ?? '');
$setTitle('Docs: ' . $slug . ' — Stardato Workspace');
?>

<article class="card">
    <h1>Documentación: <?= $e($slug) ?></h1>
    <p>
        Ruta catch-all <code>pages/docs/[...slug].php</code>: el parámetro <code>slug</code>
        recibe <strong><?= $e($slug) ?></strong> (soporta rutas profundas). Esta vista va envuelta
        por el layout anidado <code>pages/docs/_layout.php</code>, que persiste al navegar entre
        documentos mientras el shell <code>#stardato-app</code> no se reinicia.
    </p>
</article>
