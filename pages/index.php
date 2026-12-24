<?php
$setTitle('Inicio — Stardato SPA');

$store = new \Stardato\Demo\TaskStore();
$counts = $store->counts();
$percent = $counts['total'] > 0 ? (int) round($counts['completed'] * 100 / $counts['total']) : 0;

$recent = $store->all();
usort($recent, static fn(array $a, array $b): int => strcmp($b['updated_at'], $a['updated_at']));
$recent = array_slice($recent, 0, 3);
?>

<section class="page-hero">
    <h1>Stardato Hypermedia SPA</h1>
    <p>Navega entre páginas sin recargar el documento. Observa la hora de carga en la barra lateral: <strong>el layout persistente no se destruye</strong>.</p>
</section>

<section class="metrics" aria-label="Resumen del workspace">
    <div class="metric card">
        <span class="metric-value"><?= $counts['total'] ?></span>
        <span class="metric-label">Tareas totales</span>
    </div>
    <div class="metric card">
        <span class="metric-value"><?= $counts['pending'] ?></span>
        <span class="metric-label">Pendientes</span>
    </div>
    <div class="metric card">
        <span class="metric-value"><?= $counts['completed'] ?></span>
        <span class="metric-label">Completadas</span>
    </div>
    <div class="metric card">
        <span class="metric-value"><?= $percent ?>%</span>
        <span class="metric-label">Progreso</span>
    </div>
</section>

<div class="grid">
    <?= $component('ui/card', ['title' => 'Actividad reciente'], function () use ($recent, $url, $e) { ?>
        <?php if ($recent === []): ?>
            <p>Sin actividad todavía. <a href="<?= $e($url('/tasks')) ?>">Crea la primera tarea</a>.</p>
        <?php else: ?>
            <ul class="recent-list">
                <?php foreach ($recent as $task): ?>
                    <li>
                        <a href="<?= $e($url('/tasks/' . $task['id'])) ?>"><?= $e($task['title']) ?></a>
                        <span class="badge badge-status-<?= $e($task['status']) ?>"><?= $task['status'] === 'completed' ? 'Completada' : 'Pendiente' ?></span>
                        <small><?= $e($task['updated_at']) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <div class="actions">
            <a class="btn btn-primary" href="<?= $e($url('/tasks')) ?>">Abrir tablero de tareas</a>
            <a class="btn" href="<?= $e($url('/settings')) ?>">Ajustes</a>
        </div>
    <?php }) ?>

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

    <?= $component('ui/card', ['title' => '2. Web Component nativo aislado'], function () use ($jsonData) { ?>
        <p>Este Custom Element mantiene su estado interno (dibujo/notas locales) aunque Datastar actualice el servidor arriba. Su estado inicial llega vía el puente JSON de Fase 4:</p>
        <?= $jsonData('pad-home-data', ['label' => 'Estado local 60 FPS', 'note' => 'Nota semilla desde PHP (JSON)']) ?>
        <div data-signals="{padNote: ''}" data-on:pad-change="$padNote = evt.detail.note">
            <stardato-pad data-ignore-morph data-props="pad-home-data" label="Estado local 60 FPS"></stardato-pad>
            <p>Nota recibida vía <code>pad-change</code>: <strong data-text="$padNote"></strong></p>
        </div>
    <?php }) ?>
</div>
