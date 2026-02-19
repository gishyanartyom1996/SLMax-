<?php

declare(strict_types=1);

namespace Npt\Service;

/**
 * Интерфейс для управления allowlist
 */
interface AllowlistInterface
{
    public function add(string $publicKey): void;
    
    public function remove(string $publicKey): void;
    
    public function isAllowed(string $publicKey): bool;
    
    public function getAll(): array;
    
    public function initialize(string $publicKey): void;
    
    public function exists(): bool;
}

