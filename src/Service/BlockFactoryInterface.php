<?php

declare(strict_types=1);

namespace Npt\Service;

use Npt\Domain\Block;

/**
 * Интерфейс для создания блоков
 */
interface BlockFactoryInterface
{
    public function createBlock(array $payload): Block;
}

