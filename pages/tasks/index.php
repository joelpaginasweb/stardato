<?php
$setTitle('Tareas — Stardato Workspace');

$store = new \Stardato\Demo\TaskStore();

// Progressive enhancement: a plain (no-JS) form POST handled by this page
// itself mutates the demo store and answers with Post/Redirect/Get.
if ($request->method() === 'POST' && !$request->isDatastar()) {
    $action = (string) $request->input('action', '');

    if ($action === 'toggle') {
        $store->toggle((int) $request->input('id', 0));

        return new \Stardato\Response('', 303, [
            'Location' => $url('/tasks?' . http_build_query([
                'q' => (string) $request->input('q', ''),
                'status' => (string) $request->input('status', 'all'),
            ])),
        ]);
    }

    if ($action === 'create') {
        $title = (string) $request->input('title', '');
        $notes = (string) $request->input('notes', '');
        $priority = (int) $request->input('priority', 3);

        try {
            $store->create($title, $notes, $priority);

            return new \Stardato\Response('', 303, ['Location' => $url('/tasks')]);
        } catch (\InvalidArgumentException $ex) {
            return new \Stardato\Response('', 303, [
                'Location' => $url('/tasks?' . http_build_query([
                    'error' => $ex->getMessage(),
                    'title' => $title,
                    'notes' => $notes,
                    'priority' => $priority,
                ])),
            ]);
        }
    }
}

$q = (string) $request->query('q', '');
$filter = (string) $request->query('status', 'all');
if (!in_array($filter, ['all', 'pending', 'completed'], true)) {
    $filter = 'all';
}

$error = (string) $request->query('error', '');
$initialTitle = (string) $request->query('title', '');
$initialNotes = (string) $request->query('notes', '');
$initialPriority = max(1, min(5, (int) ($request->query('priority', 3))));

$tasks = $store->filter($q, $filter);
$counts = $store->counts();

$signalsJson = $e(json_encode([
    'q' => $q,
    'filter' => $filter,
    'taskTotal' => $counts['total'],
    'taskPending' => $counts['pending'],
    'taskCompleted' => $counts['completed'],
    'taskShown' => count($tasks),
    'newTitle' => $initialTitle,
    'newNotes' => $initialNotes,
    'newPriority' => $initialPriority,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP));
?>

<section class="page-hero">
    <h1>Tablero de tareas</h1>
    <p>Busca y filtra en vivo vía SSE, crea tareas sin recargar y abre el detalle para editar notas. Sin JavaScript, el formulario de filtro y los envíos siguen funcionando como peticiones HTTP clásicas.</p>
</section>

<div data-signals="<?= $signalsJson ?>">
    <div class="task-toolbar card">
        <form method="get" action="<?= $e($url('/tasks')) ?>" class="task-filters">
            <input
                type="search"
                name="q"
                value="<?= $e($q) ?>"
                placeholder="Buscar tareas…"
                aria-label="Buscar tareas"
                data-bind="q"
                data-on:input__debounce.500ms="@get('<?= $e($url('/api/tasks-filter')) ?>')"
            >
            <select
                name="status"
                aria-label="Filtrar por estado"
                data-bind="filter"
                data-on:change="@get('<?= $e($url('/api/tasks-filter')) ?>')"
            >
                <option value="all"<?= $filter === 'all' ? ' selected' : '' ?>>Todas</option>
                <option value="pending"<?= $filter === 'pending' ? ' selected' : '' ?>>Pendientes</option>
                <option value="completed"<?= $filter === 'completed' ? ' selected' : '' ?>>Completadas</option>
            </select>
            <button class="btn" type="submit">Filtrar</button>
        </form>

        <div class="actions" role="group" aria-label="Filtros rápidos">
            <button class="btn" type="button" data-on:click="$filter = 'all'; @get('<?= $e($url('/api/tasks-filter')) ?>')">Todas</button>
            <button class="btn" type="button" data-on:click="$filter = 'pending'; @get('<?= $e($url('/api/tasks-filter')) ?>')">Pendientes</button>
            <button class="btn" type="button" data-on:click="$filter = 'completed'; @get('<?= $e($url('/api/tasks-filter')) ?>')">Completadas</button>
        </div>

        <p class="task-counts">
            Mostrando <strong data-text="$taskShown"></strong> de <strong data-text="$taskTotal"></strong> tareas
            · Pendientes: <strong data-text="$taskPending"></strong>
            · Completadas: <strong data-text="$taskCompleted"></strong>
        </p>
    </div>

    <div class="card">
        <h2 class="card-heading">Nueva tarea</h2>

        <div id="task-create-errors">
            <?php if ($error !== ''): ?>
                <p class="form-error" role="alert"><?= $e($error) ?></p>
            <?php endif; ?>
        </div>

        <form
            method="post"
            action="<?= $e($url('/tasks')) ?>"
            data-on:priority-change="$newPriority = evt.detail.value"
            data-on:submit__prevent="@post('<?= $e($url('/api/tasks-create')) ?>')"
        >
            <input type="hidden" name="action" value="create">

            <label class="field">
                Título
                <input type="text" name="title" value="<?= $e($initialTitle) ?>" placeholder="Título de la tarea" data-bind="newTitle">
            </label>

            <label class="field">
                Notas (opcional)
                <textarea name="notes" rows="2" placeholder="Notas opcionales" data-bind="newNotes"><?= $e($initialNotes) ?></textarea>
            </label>

            <?= $component('tasks/priority-slider', [
                'value' => $initialPriority,
                'name' => 'priority',
                'bind' => 'newPriority',
                'label' => 'Prioridad (60 FPS)',
            ]) ?>

            <div class="actions">
                <button class="btn btn-primary" type="submit">Crear tarea</button>
            </div>
        </form>
    </div>

    <?= $component('tasks/task-list', ['tasks' => $tasks, 'q' => $q, 'status' => $filter]) ?>
</div>
