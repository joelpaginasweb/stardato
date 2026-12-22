<?php
$setTitle('Productos — Stardato SPA');

$products = [
    ['id' => 1, 'name' => 'Motor Hypermedia Core', 'price' => '$0 (MIT)'],
    ['id' => 2, 'name' => 'Adaptador Datastar SSE', 'price' => '$0 (MIT)'],
    ['id' => 3, 'name' => 'Isla Web Component', 'price' => '$0 (MIT)'],
];
?>

<h1>Productos (File-Based Routing)</h1>
<p>Ejemplo de ruta estática <code>pages/products/index.php</code> enlazando a rutas dinámicas <code>pages/products/[id].php</code>.</p>

<div class="grid">
    <?php foreach ($products as $p): ?>
        <?= $component('ui/card', ['title' => $p['name']], function () use ($p, $url, $e) { ?>
            <p>Licencia / Costo: <strong><?= $e($p['price']) ?></strong></p>
            <a class="btn btn-primary" href="<?= $e($url('/products/' . $p['id'])) ?>">
                Ver detalle #<?= $e($p['id']) ?>
            </a>
        <?php }) ?>
    <?php endforeach; ?>
</div>
