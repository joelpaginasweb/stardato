<?php
$setTitle('Streaming — Stardato Workspace');
?>

<section class="page-hero">
    <h1>Streaming SSR (Suspense-like)</h1>
    <p>El shell de esta página llega al instante; cada región diferida se parchea vía SSE cuando su productor termina. En carga directa del documento se resuelven en línea antes de responder.</p>
</section>

<div class="grid">
    <?= $component('ui/card', ['title' => 'Bloque rápido (~300 ms)'], function () use ($defer, $e) { ?>
        <?= $defer('stream-fast', static function () {
            usleep(300_000);

            return '<div id="stream-fast" class="server-box updated">Bloque rápido resuelto tras ~300 ms.</div>';
        }, '<div id="stream-fast" class="server-box">Resolviendo bloque rápido…</div>') ?>
    <?php }) ?>

    <?= $component('ui/card', ['title' => 'Bloque lento (~900 ms)'], function () use ($defer, $e) { ?>
        <?= $defer('stream-slow', static function () {
            usleep(900_000);

            return '<div id="stream-slow" class="server-box updated">Bloque lento resuelto tras ~900 ms.</div>';
        }, '<div id="stream-slow" class="server-box">Resolviendo bloque lento…</div>') ?>
    <?php }) ?>
</div>
