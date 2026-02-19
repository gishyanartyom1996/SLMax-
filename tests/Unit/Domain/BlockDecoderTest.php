<?php

declare(strict_types=1);

namespace Npt\Tests\Unit\Domain;

use Npt\Domain\Block;
use Npt\Domain\BlockDecoder;
use Npt\Domain\BlockEncoder;
use PHPUnit\Framework\TestCase;

final class BlockDecoderTest extends TestCase
{
    public function testReadValidBlock(): void
    {
        // Создаем блок
        $originalBlock = new Block(
            timestamp: 1234567890,
            previousHash: str_repeat("\x00", 32),
            payload: ['message' => 'test', 'id' => 123],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
        
        // Кодируем
        $encoder = new BlockEncoder();
        $binary = $encoder->encode($originalBlock);
        
        // Создаем поток
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $binary);
        rewind($stream);
        
        // Декодируем
        $decoder = new BlockDecoder($stream);
        $decodedBlock = $decoder->readNextBlock();
        
        fclose($stream);
        
        $this->assertNotNull($decodedBlock);
        $this->assertSame($originalBlock->timestamp, $decodedBlock->timestamp);
        $this->assertSame($originalBlock->previousHash, $decodedBlock->previousHash);
        $this->assertSame($originalBlock->payload, $decodedBlock->payload);
        $this->assertSame($originalBlock->publicKey, $decodedBlock->publicKey);
        $this->assertSame($originalBlock->signature, $decodedBlock->signature);
        $this->assertSame($originalBlock->hash, $decodedBlock->hash);
    }
    
    public function testReadNextBlockReturnsNullOnEOF(): void
    {
        $stream = fopen('php://memory', 'r+');
        $decoder = new BlockDecoder($stream);
        
        $block = $decoder->readNextBlock();
        
        fclose($stream);
        
        $this->assertNull($block);
    }
    
    public function testInvalidMagic(): void
    {
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, 'WRONG1'); // Неправильный MAGIC
        rewind($stream);
        
        $decoder = new BlockDecoder($stream);
        
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid magic');
        
        $decoder->readNextBlock();
        
        fclose($stream);
    }
    
    public function testInvalidLength(): void
    {
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, Block::MAGIC);
        fwrite($stream, pack('N', 10)); // Слишком маленький LEN
        rewind($stream);
        
        $decoder = new BlockDecoder($stream);
        
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid LEN value');
        
        $decoder->readNextBlock();
        
        fclose($stream);
    }
    
    public function testLengthMismatch(): void
    {
        $stream = fopen('php://memory', 'r+');
        
        // MAGIC
        fwrite($stream, Block::MAGIC);
        
        // LEN (неправильный)
        fwrite($stream, pack('N', 1000));
        
        // TS
        fwrite($stream, pack('J', 123));
        
        // PREV
        fwrite($stream, str_repeat("\x00", 32));
        
        // PLEN (говорим что payload 10 байт, но LEN не соответствует)
        fwrite($stream, pack('N', 10));
        
        rewind($stream);
        
        $decoder = new BlockDecoder($stream);
        
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('LEN mismatch');
        
        $decoder->readNextBlock();
        
        fclose($stream);
    }
    
    public function testInvalidJson(): void
    {
        $stream = fopen('php://memory', 'r+');
        
        // MAGIC
        fwrite($stream, Block::MAGIC);
        
        $invalidJson = '{invalid json}';
        $len = 8 + 32 + 4 + strlen($invalidJson) + 32 + 64;
        
        // LEN
        fwrite($stream, pack('N', $len));
        
        // TS
        fwrite($stream, pack('J', 123));
        
        // PREV
        fwrite($stream, str_repeat("\x00", 32));
        
        // PLEN
        fwrite($stream, pack('N', strlen($invalidJson)));
        
        // PAYLOAD (невалидный JSON)
        fwrite($stream, $invalidJson);
        
        rewind($stream);
        
        $decoder = new BlockDecoder($stream);
        
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid JSON payload');
        
        $decoder->readNextBlock();
        
        fclose($stream);
    }
    
    public function testGetCurrentPosition(): void
    {
        $stream = fopen('php://memory', 'r+');
        $decoder = new BlockDecoder($stream);
        
        $this->assertSame(0, $decoder->getCurrentPosition());
        
        fwrite($stream, 'test');
        $this->assertSame(4, $decoder->getCurrentPosition());
        
        fclose($stream);
    }
    
    public function testReadMultipleBlocks(): void
    {
        $encoder = new BlockEncoder();
        
        // Создаем 3 блока
        $blocks = [];
        for ($i = 0; $i < 3; $i++) {
            $blocks[] = new Block(
                timestamp: 1000 + $i,
                previousHash: random_bytes(32),
                payload: ['id' => $i],
                publicKey: random_bytes(32),
                signature: random_bytes(64),
                hash: random_bytes(32)
            );
        }
        
        // Записываем все в поток
        $stream = fopen('php://memory', 'r+');
        foreach ($blocks as $block) {
            fwrite($stream, $encoder->encode($block));
        }
        rewind($stream);
        
        // Читаем все блоки
        $decoder = new BlockDecoder($stream);
        $decodedBlocks = [];
        
        while (($block = $decoder->readNextBlock()) !== null) {
            $decodedBlocks[] = $block;
        }
        
        fclose($stream);
        
        $this->assertCount(3, $decodedBlocks);
        $this->assertSame(0, $decodedBlocks[0]->payload['id']);
        $this->assertSame(1, $decodedBlocks[1]->payload['id']);
        $this->assertSame(2, $decodedBlocks[2]->payload['id']);
    }
}

