<?php

declare(strict_types=1);

namespace Npt\Service;

use Npt\Domain\KeyManagerInterface;
use Npt\Repository\LogWriterInterface;

/**
 * Сервис для инициализации нового лога
 */
final class InitService
{
    public function __construct(
        private readonly LogWriterInterface $writer,
        private readonly AllowlistInterface $allowlist,
        private readonly KeyManagerInterface $keyManager
    ) {
    }

    /**
     * Инициализирует новый лог
     */
    public function initialize(): void
    {
        if ($this->writer->logExists()) {
            throw new \RuntimeException('Log already initialized');
        }
        
        if ($this->allowlist->exists()) {
            throw new \RuntimeException('Allowlist already exists');
        }
        
        if ($this->keyManager->keysExist()) {
            throw new \RuntimeException('Keys already exist');
        }
        
        // Генерируем ключи
        $keys = $this->keyManager->generateKeyPair();
        
        // Создаем allowlist с нашим публичным ключом
        $this->allowlist->initialize($keys['public']);
        
        // Создаем пустой лог-файл
        $this->writer->createLog();
    }
}

