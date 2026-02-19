<?php

declare(strict_types=1);

namespace Npt\Domain;

/**
 * Вычисляет SHA256 хеши
 */
final class BlockHasher
{
    /**
     * Вычисляет SHA256 хеш от данных
     */
    public function hash(string $data): string
    {
        return hash('sha256', $data, binary: true);
    }

    /**
     * Вычисляет хеш блока (от LEN до SIG включительно)
     */
    public function hashBlock(Block $block, BlockEncoder $encoder): string
    {
        $payloadJson = $block->getPayloadJson();
        
        $data = $encoder->encodeForHashing(
            timestamp: $block->timestamp,
            previousHash: $block->previousHash,
            payloadJson: $payloadJson,
            publicKey: $block->publicKey,
            signature: $block->signature
        );
        
        return $this->hash($data);
    }

    /**
     * Верифицирует хеш блока
     */
    public function verifyBlockHash(Block $block, BlockEncoder $encoder): bool
    {
        $calculatedHash = $this->hashBlock($block, $encoder);
        return hash_equals($calculatedHash, $block->hash);
    }
}

