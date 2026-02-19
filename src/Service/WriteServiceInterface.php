<?php

declare(strict_types=1);

namespace Npt\Service;

/**
 * Интерфейс для записи блоков
 */
interface WriteServiceInterface
{
    public function write(array $payload): void;
}

