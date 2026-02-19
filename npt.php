#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

// Используем текущую рабочую директорию, а не директорию скрипта
$baseDir = getcwd();
$app = new Npt\Application($baseDir);
$app->run($argv);

