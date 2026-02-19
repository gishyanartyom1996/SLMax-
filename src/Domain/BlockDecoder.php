<?php

declare(strict_types=1);

namespace Npt\Domain;

/**
 * Десериализует Block из бинарного потока
 */
final class BlockDecoder
{
    /**
     * @var resource
     */
    private $stream;
    
    /**
     * @param resource $stream
     */
    public function __construct($stream)
    {
        if (!is_resource($stream)) {
            throw new \InvalidArgumentException('Stream must be a valid resource');
        }
        $this->stream = $stream;
    }

    /**
     * Читает следующий блок из потока
     * 
     * @return Block|null Блок или null если достигнут EOF
     * @throws \RuntimeException при ошибке чтения или невалидных данных
     */
    public function readNextBlock(): ?Block
    {
        // Читаем MAGIC
        $magic = $this->readBytes(Block::MAGIC_LENGTH);
        if ($magic === null) {
            return null; // EOF
        }
        
        if ($magic !== Block::MAGIC) {
            throw new \RuntimeException(
                sprintf('Invalid magic: expected %s, got %s', 
                    bin2hex(Block::MAGIC), 
                    bin2hex($magic)
                )
            );
        }
        
        // Читаем LEN
        $lenData = $this->readBytes(Block::LEN_SIZE, strict: true);
        $len = unpack('N', $lenData)[1];
        
        if ($len < Block::TS_SIZE + Block::PREV_SIZE + Block::PLEN_SIZE + Block::PUB_SIZE + Block::SIG_SIZE) {
            throw new \RuntimeException("Invalid LEN value: {$len}");
        }
        
        // Читаем TS
        $tsData = $this->readBytes(Block::TS_SIZE, strict: true);
        $timestamp = unpack('J', $tsData)[1];
        
        // Читаем PREV
        $previousHash = $this->readBytes(Block::PREV_SIZE, strict: true);
        
        // Читаем PLEN
        $plenData = $this->readBytes(Block::PLEN_SIZE, strict: true);
        $payloadLength = unpack('N', $plenData)[1];
        
        // Валидируем PLEN относительно LEN
        $expectedLen = Block::TS_SIZE + Block::PREV_SIZE + Block::PLEN_SIZE 
            + $payloadLength + Block::PUB_SIZE + Block::SIG_SIZE;
        
        if ($len !== $expectedLen) {
            throw new \RuntimeException(
                "LEN mismatch: LEN={$len}, but calculated={$expectedLen} from PLEN={$payloadLength}"
            );
        }
        
        // Читаем PAYLOAD
        $payloadJson = $this->readBytes($payloadLength, strict: true);
        
        try {
            $payload = json_decode($payloadJson, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException("Invalid JSON payload: {$e->getMessage()}");
        }
        
        // Читаем PUB
        $publicKey = $this->readBytes(Block::PUB_SIZE, strict: true);
        
        // Читаем SIG
        $signature = $this->readBytes(Block::SIG_SIZE, strict: true);
        
        // Читаем HASH
        $hash = $this->readBytes(Block::HASH_SIZE, strict: true);
        
        return new Block(
            timestamp: $timestamp,
            previousHash: $previousHash,
            payload: $payload,
            publicKey: $publicKey,
            signature: $signature,
            hash: $hash,
        );
    }

    /**
     * Читает точное количество байт из потока
     * 
     * @param int $length Количество байт для чтения
     * @param bool $strict Если true, бросает исключение при неполном чтении
     * @return string|null Прочитанные байты или null при EOF (только если $strict=false)
     * @throws \RuntimeException при ошибке чтения
     */
    private function readBytes(int $length, bool $strict = false): ?string
    {
        if ($length <= 0) {
            throw new \InvalidArgumentException('Length must be positive');
        }
        
        $data = fread($this->stream, $length);
        
        if ($data === false) {
            throw new \RuntimeException('Failed to read from stream');
        }
        
        if ($data === '') {
            if ($strict) {
                throw new \RuntimeException("Unexpected EOF: expected {$length} bytes");
            }
            return null;
        }
        
        $actualLength = strlen($data);
        
        if ($actualLength < $length) {
            throw new \RuntimeException(
                "Incomplete read: expected {$length} bytes, got {$actualLength}"
            );
        }
        
        return $data;
    }

    public function getCurrentPosition(): int
    {
        $pos = ftell($this->stream);
        if ($pos === false) {
            throw new \RuntimeException('Failed to get stream position');
        }
        return $pos;
    }
}

