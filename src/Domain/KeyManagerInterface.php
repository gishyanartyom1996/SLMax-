<?php

declare(strict_types=1);

namespace Npt\Domain;

/**
 * Интерфейс для управления ключами
 */
interface KeyManagerInterface
{
    public function generateKeyPair(): array;
    
    public function loadSecretKey(): string;
    
    public function loadPublicKey(): string;
    
    public function keysExist(): bool;
}

