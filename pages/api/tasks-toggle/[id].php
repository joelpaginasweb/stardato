<?php

/** @var Stardato\DatastarAdapter $datastar */
$store = new \Stardato\Demo\TaskStore();
$signals = \Stardato\Demo\Signals::read($datastar);

// The id travels in the URL (rendered per item by the list component):
// sibling per-item data-signals scopes would clobber each other in Datastar.
$id = (int) ($params['id'] ?? $signals['toggleId'] ?? $request->input('id', 0));
$q = (string) ($signals['q'] ?? $request->input('q', ''));
$filter = (string) ($signals['filter'] ?? $signals['status'] ?? $request->input('status', 'all'));
if (!in_array($filter, ['all', 'pending', 'completed'], true)) {
    $filter = 'all';
}

$store->toggle($id);

if (!$request->isDatastar()) {
    return new \Stardato\Response('', 303, [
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
