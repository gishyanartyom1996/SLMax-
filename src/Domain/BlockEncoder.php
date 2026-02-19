<?php

declare(strict_types=1);

namespace Npt\Domain;

/**
 * Сериализует Block в бинарный формат
 */
final class BlockEncoder
{
    /**
     * Кодирует блок в бинарный формат
     * 
     * Формат:
     * MAGIC(6) = "NOVIJ1"
     * LEN(4, BE) - длина от TS до SIG включительно
     * TS(8, BE)
     * PREV(32)
     * PLEN(4, BE)
     * PAYLOAD(PLEN)
     * PUB(32)
     * SIG(64)
     * HASH(32)
     */
    public function encode(Block $block): string
    {
        $payloadJson = $block->getPayloadJson();
        $payloadLength = strlen($payloadJson);
        
        // LEN = TS + PREV + PLEN + PAYLOAD + PUB + SIG
        $len = Block::TS_SIZE 
            + Block::PREV_SIZE 
            + Block::PLEN_SIZE 
            + $payloadLength 
            + Block::PUB_SIZE 
            + Block::SIG_SIZE;
        
        $binary = Block::MAGIC;
        $binary .= pack('N', $len);
        $binary .= pack('J', $block->timestamp);
        $binary .= $block->previousHash;
        $binary .= pack('N', $payloadLength);
        $binary .= $payloadJson;
        $binary .= $block->publicKey;
        $binary .= $block->signature;
        $binary .= $block->hash;
        
        return $binary;
    }

    /**
     * Кодирует данные для подписи: sha256(TS | PREV | PAYLOAD)
     */
    public function encodeForSigning(int $timestamp, string $previousHash, string $payloadJson): string
    {
        $data = pack('J', $timestamp);
        $data .= $previousHash;
        $data .= $payloadJson;
        
        return $data;
    }

    /**
     * Возвращает диапазон данных для хеширования (от LEN до SIG включительно)
     */
    public function encodeForHashing(
        int $timestamp,
        string $previousHash,
        string $payloadJson,
        string $publicKey,
        string $signature
    ): string {
        $payloadLength = strlen($payloadJson);
        
        $len = Block::TS_SIZE 
            + Block::PREV_SIZE 
            + Block::PLEN_SIZE 
            + $payloadLength 
            + Block::PUB_SIZE 
            + Block::SIG_SIZE;
        
        $data = pack('N', $len);
        $data .= pack('J', $timestamp);
        $data .= $previousHash;
        $data .= pack('N', $payloadLength);
        $data .= $payloadJson;
        $data .= $publicKey;
        $data .= $signature;
        
        return $data;
    }
}

