<?php

/** @var Omephy\DatastarAdapter $datastar */
$store = new \Omephy\Demo\TaskStore();
$signals = \Omephy\Demo\Signals::read($datastar);

$q = (string) ($signals['q'] ?? $request->query('q', ''));
$filter = (string) ($signals['filter'] ?? $signals['status'] ?? $request->query('status', 'all'));
if (!in_array($filter, ['all', 'pending', 'completed'], true)) {
    $filter = 'all';
}

if (!$request->isDatastar()) {
    return new \Omephy\Response('', 303, [
        'Location' => $url('/tasks?' . http_build_query(['q' => $q, 'status' => $filter])),
    ]);
}

$tasks = $store->filter($q, $filter);
$counts = $store->counts();
$listHtml = $component('tasks/task-list', ['tasks' => $tasks, 'q' => $q, 'status' => $filter]);

return $datastar->sse(static function ($sse) use ($listHtml, $tasks, $counts): void {
    $sse->patchElements($listHtml, ['selector' => '#task-list']);
    $sse->patchSignals([
        'taskShown' => count($tasks),
        'taskTotal' => $counts['total'],
        'taskPending' => $counts['pending'],
        'taskCompleted' => $counts['completed'],
    ]);
});
