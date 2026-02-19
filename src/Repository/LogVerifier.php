<?php

declare(strict_types=1);

namespace Npt\Repository;

use Npt\Domain\Block;
use Npt\Domain\BlockDecoder;
use Npt\Domain\BlockEncoder;
use Npt\Domain\BlockHasher;
use Npt\Domain\BlockSigner;

/**
 * Верификатор целостности лога
 */
final class LogVerifier
{
    private const DEFAULT_LOG_FILE = 'data.npt';

    public function __construct(
        private readonly string $baseDir,
        private readonly BlockHasher $hasher,
        private readonly BlockSigner $signer,
        private readonly BlockEncoder $encoder
    ) {
    }

    /**
     * Верифицирует весь лог
     * 
     * @return array{valid: bool, errors: array<array{block: int, offset: int, type: string, message: string}>}
     */
    public function verify(): array
    {
        $logPath = $this->getLogPath();
        
        if (!file_exists($logPath)) {
            return [
                'valid' => false,
                'errors' => [
                    [
                        'block' => -1,
                        'offset' => 0,
                        'type' => 'missing_file',
                        'message' => 'Log file does not exist',
                    ],
                ],
            ];
        }
        
        $fp = fopen($logPath, 'rb');
        if ($fp === false) {
            throw new \RuntimeException("Failed to open log file: {$logPath}");
        }
        
        try {
            return $this->verifyStream($fp);
        } finally {
            fclose($fp);
        }
    }

    /**
     * @param resource $fp
     */
    private function verifyStream($fp): array
    {
        $decoder = new BlockDecoder($fp);
        $errors = [];
        $index = 0;
        $previousHash = str_repeat("\x00", 32);
        
        while (true) {
            $blockOffset = $decoder->getCurrentPosition();
            
            try {
                $block = $decoder->readNextBlock();
                
                if ($block === null) {
                    break; // EOF
                }
                
                // Проверка 1: Верификация хеша блока
                if (!$this->hasher->verifyBlockHash($block, $this->encoder)) {
                    $errors[] = [
                        'block' => $index,
                        'offset' => $blockOffset,
                        'type' => 'invalid_hash',
                        'message' => 'Block hash verification failed',
                    ];
                }
                
                // Проверка 2: Верификация подписи
                if (!$this->signer->verify($block)) {
                    $errors[] = [
                        'block' => $index,
                        'offset' => $blockOffset,
                        'type' => 'invalid_signature',
                        'message' => 'Block signature verification failed',
                    ];
                }
                
                // Проверка 3: Цепочка PREV
                if (!hash_equals($block->previousHash, $previousHash)) {
                    $errors[] = [
                        'block' => $index,
                        'offset' => $blockOffset,
                        'type' => 'broken_chain',
                        'message' => sprintf(
                            'PREV hash mismatch: expected %s, got %s',
                            bin2hex($previousHash),
                            bin2hex($block->previousHash)
                        ),
                    ];
                }
                
                $previousHash = $block->hash;
                $index++;
                
            } catch (\RuntimeException $e) {
                $errors[] = [
                    'block' => $index,
                    'offset' => $blockOffset,
                    'type' => 'decode_error',
                    'message' => $e->getMessage(),
                ];
                break; // Не можем продолжить после ошибки декодирования
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    private function getLogPath(): string
    {
        return $this->baseDir . '/' . self::DEFAULT_LOG_FILE;
    }
}

