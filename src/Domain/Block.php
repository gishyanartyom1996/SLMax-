<?php

declare(strict_types=1);

namespace Npt\Domain;

/**
 * Immutable value object представляющий блок в логе
 */
final readonly class Block
{
    public const MAGIC = 'NOVIJ1';
    public const MAGIC_LENGTH = 6;
    public const LEN_SIZE = 4;
    public const TS_SIZE = 8;
    public const PREV_SIZE = 32;
    public const PLEN_SIZE = 4;
    public const PUB_SIZE = 32;
    public const SIG_SIZE = 64;
    public const HASH_SIZE = 32;
    
    public const HEADER_SIZE = self::MAGIC_LENGTH 
        + self::LEN_SIZE 
        + self::TS_SIZE 
        + self::PREV_SIZE 
        + self::PLEN_SIZE;

    public function __construct(
        public int $timestamp,
        public string $previousHash,
        public array $payload,
        public string $publicKey,
        public string $signature,
        public string $hash,
    ) {
        if (strlen($previousHash) !== self::PREV_SIZE) {
            throw new \InvalidArgumentException('Previous hash must be 32 bytes');
        }
        
        if (strlen($publicKey) !== self::PUB_SIZE) {
            throw new \InvalidArgumentException('Public key must be 32 bytes');
        }
        
        if (strlen($signature) !== self::SIG_SIZE) {
            throw new \InvalidArgumentException('Signature must be 64 bytes');
        }
        
        if (strlen($hash) !== self::HASH_SIZE) {
            throw new \InvalidArgumentException('Hash must be 32 bytes');
        }
    }

    public function getPayloadJson(): string
    {
        return json_encode($this->payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public function getTotalSize(): int
    {
        $payloadJson = $this->getPayloadJson();
        return self::MAGIC_LENGTH
            + self::LEN_SIZE
            + self::TS_SIZE
            + self::PREV_SIZE
            + self::PLEN_SIZE
            + strlen($payloadJson)
            + self::PUB_SIZE
            + self::SIG_SIZE
            + self::HASH_SIZE;
    }
}

