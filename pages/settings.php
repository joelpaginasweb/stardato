<?php
$setTitle('Ajustes — Stardato Workspace');
?>

<section class="page-hero">
    <h1>Ajustes y preferencias</h1>
    <p>Esta vista demuestra la persistencia del shell <code>#stardato-app</code>: navega fuera y vuelve con Atrás/Adelante; la barra lateral y su hora de carga no se reinician.</p>
</section>

<div class="grid">
    <?= $component('ui/card', ['title' => 'Tema de la interfaz (señal local)'], function () use ($url, $e) { ?>
        <div data-signals="{theme: 'claro'}">
            <p>Tema actual: <strong data-text="$theme"></strong></p>
            <div class="actions">
                <button class="btn" type="button" data-on:click="$theme = 'claro'; document.documentElement.dataset.theme = 'claro'">Tema claro</button>
                <button class="btn" type="button" data-on:click="$theme = 'oscuro'; document.documentElement.dataset.theme = 'oscuro'">Tema oscuro</button>
            </div>
            <p class="task-meta">El cambio se aplica sobre el documento persistente sin recargar la página ni perder la navegación.</p>
        </div>
    <?php }) ?>

    <?= $component('ui/card', ['title' => 'Acerca de esta demo'], function () use ($url, $e) { ?>
        <p>Workspace de referencia construido solo con PHP, Datastar, APIs nativas del navegador y Web Components. Sin Node.js en producción y sin base de datos en el core.</p>
        <div class="actions">
            <a class="btn btn-primary" href="<?= $e($url('/tasks')) ?>">Abrir el tablero de tareas</a>
            <a class="btn" href="<?= $e($url('/')) ?>">Volver al resumen</a>
        </div>
    <?php }) ?>
</div>
