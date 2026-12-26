<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new Omephy\Application(dirname(__DIR__));
$app->run();
