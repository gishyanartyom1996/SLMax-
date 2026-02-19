<?php

declare(strict_types=1);

namespace Npt\Repository;

use Npt\Domain\Block;
use Npt\Domain\BlockDecoder;

/**
 * Поисковый движок для потокового поиска по логу
 */
final class SearchEngine
{
    private const DEFAULT_LOG_FILE = 'data.npt';

    public function __construct(
        private readonly string $baseDir
    ) {
    }

    /**
     * Выполняет поиск по критериям
     * 
     * @param array{
     *   query?: string,
     *   field?: array<string, mixed>,
     *   since?: int,
     *   until?: int,
     *   pub?: string
     * } $criteria
     * @return \Generator<int, Block>
     */
    public function search(array $criteria): \Generator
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
            
            while (true) {
                try {
                    $block = $decoder->readNextBlock();
                    
                    if ($block === null) {
                        break;
                    }
                    
                    if ($this->matchesCriteria($block, $criteria)) {
                        yield $index => $block;
                    }
                    
                    $index++;
                } catch (\RuntimeException $e) {
                    // Пропускаем поврежденные блоки
                    error_log("Search: Skip block #{$index}: {$e->getMessage()}");
                    break;
                }
            }
        } finally {
            fclose($fp);
        }
    }

    private function matchesCriteria(Block $block, array $criteria): bool
    {
        // Фильтр по текстовому поиску в payload
        if (isset($criteria['query'])) {
            $payloadJson = $block->getPayloadJson();
            if (stripos($payloadJson, $criteria['query']) === false) {
                return false;
            }
        }
        
        // Фильтр по полям payload
        if (isset($criteria['field'])) {
            foreach ($criteria['field'] as $key => $value) {
                if (!isset($block->payload[$key])) {
                    return false;
                }
                
                // Строгое сравнение типов
                if ($block->payload[$key] !== $value) {
                    return false;
                }
            }
        }
        
        // Фильтр по времени (от)
        if (isset($criteria['since'])) {
            if ($block->timestamp < $criteria['since']) {
                return false;
            }
        }
        
        // Фильтр по времени (до)
        if (isset($criteria['until'])) {
            if ($block->timestamp > $criteria['until']) {
                return false;
            }
        }
        
        // Фильтр по публичному ключу
        if (isset($criteria['pub'])) {
            if (!hash_equals($block->publicKey, $criteria['pub'])) {
                return false;
            }
        }
        
        return true;
    }

    private function getLogPath(): string
    {
        return $this->baseDir . '/' . self::DEFAULT_LOG_FILE;
    }
}

