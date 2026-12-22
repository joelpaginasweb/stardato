<?php
$setTitle('Acerca — Stardato SPA');
?>

<?= $component('ui/card', ['title' => 'Acerca de Stardato'], function () use ($url, $e) { ?>
    <p>Stardato es un prototipo de framework UI <strong>Hypermedia-first</strong> para construir aplicaciones SPA modernas con:</p>
    <ul>
        <li><strong>PHP 8.3+:</strong> Enrutador por archivos, layouts persistentes y componentes con props y slots.</li>
        <li><strong>Datastar:</strong> Signals reactivas, peticiones declarativas y morphing del DOM vía SSE.</li>
        <li><strong>APIs nativas:</strong> <code>History API</code> + <code>View Transitions API</code> en un script mínimo.</li>
        <li><strong>Web Components nativos:</strong> Islas aisladas para interacción compleja a 60 FPS.</li>
    </ul>
    <p><a class="btn" href="<?= $e($url('/products')) ?>">Ver catálogo de productos →</a></p>
<?php }) ?>
