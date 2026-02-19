<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

// Создаем временную директорию для тестов
define('TEST_TMP_DIR', __DIR__ . '/tmp');

if (!is_dir(TEST_TMP_DIR)) {
    mkdir(TEST_TMP_DIR, 0777, true);
}

// Helper функция для очистки тестовых файлов
function cleanupTestFiles(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    
    foreach ($files as $file) {
        if ($file->isDir()) {
            rmdir($file->getRealPath());
        } else {
            unlink($file->getRealPath());
        }
    }
}

// Очистка после всех тестов
register_shutdown_function(function () {
    cleanupTestFiles(TEST_TMP_DIR);
    if (is_dir(TEST_TMP_DIR)) {
        rmdir(TEST_TMP_DIR);
    }
});

