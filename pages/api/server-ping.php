<?php

/** @var Stardato\DatastarAdapter $datastar */
$signals = $datastar->readSignals();
$count = (int) ($signals['count'] ?? 0);
$next = $count + 1;
$time = date('H:i:s');

return $datastar->sse(static function ($sse) use ($next, $time): void {
    $sse->patchElements(
        "<div id=\"server-output\" class=\"server-box updated\">"
        . "Respuesta SSE desde PHP a las <strong>$time</strong> · Nuevo count: <strong>$next</strong>"
        . "</div>"
    );
    $sse->patchSignals(['count' => $next]);
});
