<?php

declare(strict_types=1);

namespace Npt\Repository;

use Npt\Domain\Block;

/**
 * Интерфейс для append-only writer
 */
interface LogWriterInterface
{
    public function append(Block $block): void;
    
    public function getLastBlockHash(): string;
    
    public function logExists(): bool;
    
    public function createLog(): void;
}

