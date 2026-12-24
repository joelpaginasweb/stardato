<?php

/** @var Stardato\DatastarAdapter $datastar */
$store = new \Stardato\Demo\TaskStore();
$signals = \Stardato\Demo\Signals::read($datastar);

$title = (string) ($signals['newTitle'] ?? $request->input('title', ''));
$notes = (string) ($signals['newNotes'] ?? $request->input('notes', ''));
$priority = (int) ($signals['newPriority'] ?? $request->input('priority', 3));
$q = (string) ($signals['q'] ?? '');
$filter = (string) ($signals['filter'] ?? $signals['status'] ?? 'all');
if (!in_array($filter, ['all', 'pending', 'completed'], true)) {
    $filter = 'all';
}

try {
    $store->create($title, $notes, $priority);
} catch (\InvalidArgumentException $ex) {
    if (!$request->isDatastar()) {
        return new \Stardato\Response('', 303, [
            'Location' => $url('/tasks?' . http_build_query([
                'error' => $ex->getMessage(),
                'title' => $title,
                'notes' => $notes,
                'priority' => $priority,
            ])),
        ]);
    }

    $message = $e($ex->getMessage());

    return $datastar->sse(static function ($sse) use ($message): void {
        $sse->patchElements(
            '<div id="task-create-errors"><p class="form-error" role="alert">' . $message . '</p></div>',
            ['selector' => '#task-create-errors'],
        );
    });
}

if (!$request->isDatastar()) {
    return new \Stardato\Response('', 303, ['Location' => $url('/tasks')]);
}

$tasks = $store->filter($q, $filter);
$counts = $store->counts();
$listHtml = $component('tasks/task-list', ['tasks' => $tasks, 'q' => $q, 'status' => $filter]);

return $datastar->sse(static function ($sse) use ($listHtml, $tasks, $counts): void {
    $sse->patchElements(
        '<div id="task-create-errors"></div>',
        ['selector' => '#task-create-errors'],
    );
    $sse->patchElements($listHtml, ['selector' => '#task-list']);
    $sse->patchSignals([
        'newTitle' => '',
        'newNotes' => '',
        'taskShown' => count($tasks),
        'taskTotal' => $counts['total'],
        'taskPending' => $counts['pending'],
        'taskCompleted' => $counts['completed'],
    ]);
});
