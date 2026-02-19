<?php

declare(strict_types=1);

namespace Npt\Repository;

use Npt\Domain\Block;
use Npt\Domain\BlockEncoder;

/**
 * Append-only writer для бинарного лога
 */
final class LogWriter implements LogWriterInterface
{
    private const DEFAULT_LOG_FILE = 'data.npt';

    public function __construct(
        private readonly string $baseDir,
        private readonly BlockEncoder $encoder
    ) {
    }

    /**
     * Добавляет блок в конец лога
     */
    public function append(Block $block): void
    {
        $logPath = $this->getLogPath();
        $binary = $this->encoder->encode($block);
        
        $fp = fopen($logPath, 'ab');
        if ($fp === false) {
            throw new \RuntimeException("Failed to open log file: {$logPath}");
        }
        
        try {
            if (flock($fp, LOCK_EX)) {
                $written = fwrite($fp, $binary);
                
                if ($written === false || $written !== strlen($binary)) {
                    throw new \RuntimeException('Failed to write block to log');
                }
                
                fflush($fp);
                flock($fp, LOCK_UN);
            } else {
                throw new \RuntimeException('Failed to acquire lock on log file');
            }
        } finally {
            fclose($fp);
        }
    }

    /**
     * Читает хеш последнего блока (для построения цепочки)
     * 
     * @return string 32-байтовый хеш или null-байты если лог пуст
     */
    public function getLastBlockHash(): string
    {
        $logPath = $this->getLogPath();
        
        if (!file_exists($logPath) || filesize($logPath) === 0) {
            return str_repeat("\x00", 32);
        }
        
        $fp = fopen($logPath, 'rb');
        if ($fp === false) {
            throw new \RuntimeException("Failed to open log file: {$logPath}");
        }
        
        try {
            // Перемещаемся в конец и ищем последний блок
            fseek($fp, -Block::HASH_SIZE, SEEK_END);
            $hash = fread($fp, Block::HASH_SIZE);
            
            if ($hash === false || strlen($hash) !== Block::HASH_SIZE) {
                throw new \RuntimeException('Failed to read last block hash');
            }
            
            return $hash;
        } finally {
            fclose($fp);
        }
    }

    /**
     * Проверяет существование лог-файла
     */
    public function logExists(): bool
    {
        return file_exists($this->getLogPath());
    }

    /**
     * Создает пустой лог-файл
     */
    public function createLog(): void
    {
        $logPath = $this->getLogPath();
        
        if (file_exists($logPath)) {
            throw new \RuntimeException("Log file already exists: {$logPath}");
        }
        
        if (touch($logPath) === false) {
            throw new \RuntimeException("Failed to create log file: {$logPath}");
        }
        
        chmod($logPath, 0644);
    }

    private function getLogPath(): string
    {
        return $this->baseDir . '/' . self::DEFAULT_LOG_FILE;
    }
}

