<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new Stardato\Application(dirname(__DIR__));
$app->run();
