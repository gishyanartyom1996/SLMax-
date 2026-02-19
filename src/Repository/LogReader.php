<?php

declare(strict_types=1);

namespace Npt\Repository;

use Npt\Domain\Block;
use Npt\Domain\BlockDecoder;

/**
 * Потоковый reader бинарного лога
 */
final class LogReader
{
    private const DEFAULT_LOG_FILE = 'data.npt';

    public function __construct(
        private readonly string $baseDir
    ) {
    }

    /**
     * Читает все блоки из лога
     * 
     * @return \Generator<int, Block> Генератор блоков с индексами
     */
    public function readAll(): \Generator
    {
        yield from $this->read(offset: 0, limit: null);
    }

    /**
     * Читает блоки начиная с указанного offset
     * 
     * @param int $offset Начальный индекс блока (0-based)
     * @param int|null $limit Максимальное количество блоков или null для всех
     * @return \Generator<int, Block>
     */
    public function read(int $offset = 0, ?int $limit = null): \Generator
    {
        $logPath = $this->getLogPath();
        
        if (!file_exists($logPath)) {
            return;
        }
        
        $fp = fopen($logPath, 'rb');
        if ($fp === false) {
            throw new \RuntimeException("Failed to open log file: {$logPath}");
        }
        
        try {
            $decoder = new BlockDecoder($fp);
            $index = 0;
            $read = 0;
            
            while (true) {
                $fileOffset = $decoder->getCurrentPosition();
                
                try {
                    $block = $decoder->readNextBlock();
                    
                    if ($block === null) {
                        break; // EOF
                    }
                    
                    if ($index >= $offset) {
                        yield $index => $block;
                        $read++;
                        
                        if ($limit !== null && $read >= $limit) {
                            break;
                        }
                    }
                    
                    $index++;
                } catch (\RuntimeException $e) {
                    // Логируем ошибку и пропускаем поврежденный блок
                    error_log("Block #{$index} at offset {$fileOffset}: {$e->getMessage()}");
                    break;
                }
            }
        } finally {
            fclose($fp);
        }
    }

    /**
     * Подсчитывает количество блоков в логе
     */
    public function count(): int
    {
        $count = 0;
        foreach ($this->readAll() as $_) {
            $count++;
        }
        return $count;
    }

    /**
     * Проверяет существование лог-файла
     */
    public function logExists(): bool
    {
        return file_exists($this->getLogPath());
    }

    private function getLogPath(): string
    {
        return $this->baseDir . '/' . self::DEFAULT_LOG_FILE;
    }
}

