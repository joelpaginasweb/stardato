<?php
$setTitle('Inicio — Stardato SPA');
?>

<section class="page-hero">
    <h1>Stardato Hypermedia SPA</h1>
    <p>Navega entre páginas sin recargar el documento. Observa la hora de carga en la barra superior: <strong>el layout persistente no se destruye</strong>.</p>
</section>

<div class="grid">
    <?= $component('ui/card', ['title' => '1. Reactividad local + SSE (Datastar)'], function () use ($url, $e) { ?>
        <div data-signals="{ count: 0, note: 'Hola Stardato' }">
            <p>Señal local <code>$count</code>: <strong data-text="$count"></strong></p>
            <div class="actions">
                <button class="btn" data-on:click="$count++">+1 Local (sin servidor)</button>
                <button class="btn btn-primary" data-on:click="@get('<?= $e($url('/api/server-ping')) ?>')">
                    Consultar al servidor PHP (SSE)
                </button>
            </div>
            <div id="server-output" class="server-box">
                Esperando respuesta del servidor PHP...
            </div>
        </div>
    <?php }) ?>

    <?= $component('ui/card', ['title' => '2. Web Component nativo aislado'], function () { ?>
        <p>Este Custom Element mantiene su estado interno (dibujo/notas locales) aunque Datastar actualice el servidor arriba:</p>
        <div data-signals="{padNote: ''}" data-on:pad-change="$padNote = evt.detail.note">
            <stardato-pad data-ignore-morph label="Estado local 60 FPS"></stardato-pad>
            <p>Nota recibida vía <code>pad-change</code>: <strong data-text="$padNote"></strong></p>
        </div>
    <?php }) ?>
</div>
