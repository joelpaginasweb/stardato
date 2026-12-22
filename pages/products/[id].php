<?php
$id = $params['id'] ?? '0';
$setTitle("Producto #$id — Stardato SPA");
?>

<?= $component('ui/card', ['title' => "Detalle del Producto #$id"], function () use ($id, $url, $e) { ?>
    <p>Parámetro dinámico resuelto desde <code>pages/products/[id].php</code>: <strong>id = <?= $e($id) ?></strong></p>
    <p>Prueba usar los botones <strong>Atrás / Adelante</strong> del navegador para comprobar <code>popstate</code>.</p>
    <a class="btn" href="<?= $e($url('/products')) ?>">← Volver a productos</a>
<?php }) ?>
