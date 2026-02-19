<?php

declare(strict_types=1);

namespace Npt\Tests\Unit\Domain;

use Npt\Domain\Block;
use PHPUnit\Framework\TestCase;

final class BlockTest extends TestCase
{
    public function testBlockCreation(): void
    {
        $timestamp = 1234567890;
        $previousHash = str_repeat("\x00", 32);
        $payload = ['message' => 'test'];
        $publicKey = random_bytes(32);
        $signature = random_bytes(64);
        $hash = random_bytes(32);
        
        $block = new Block(
            timestamp: $timestamp,
            previousHash: $previousHash,
            payload: $payload,
            publicKey: $publicKey,
            signature: $signature,
            hash: $hash
        );
        
        $this->assertSame($timestamp, $block->timestamp);
        $this->assertSame($previousHash, $block->previousHash);
        $this->assertSame($payload, $block->payload);
        $this->assertSame($publicKey, $block->publicKey);
        $this->assertSame($signature, $block->signature);
        $this->assertSame($hash, $block->hash);
    }
    
    public function testInvalidPreviousHashLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Previous hash must be 32 bytes');
        
        new Block(
            timestamp: 123,
            previousHash: 'invalid',
            payload: [],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
    }
    
    public function testInvalidPublicKeyLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Public key must be 32 bytes');
        
        new Block(
            timestamp: 123,
            previousHash: str_repeat("\x00", 32),
            payload: [],
            publicKey: 'invalid',
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
    }
    
    public function testInvalidSignatureLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Signature must be 64 bytes');
        
        new Block(
            timestamp: 123,
            previousHash: str_repeat("\x00", 32),
            payload: [],
            publicKey: random_bytes(32),
            signature: 'invalid',
            hash: random_bytes(32)
        );
    }
    
    public function testInvalidHashLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Hash must be 32 bytes');
        
        new Block(
            timestamp: 123,
            previousHash: str_repeat("\x00", 32),
            payload: [],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: 'invalid'
        );
    }
    
    public function testGetPayloadJson(): void
    {
        $payload = ['message' => 'test', 'number' => 123];
        
        $block = new Block(
            timestamp: 123,
            previousHash: str_repeat("\x00", 32),
            payload: $payload,
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
        
        $json = $block->getPayloadJson();
        $this->assertJson($json);
        $this->assertEquals($payload, json_decode($json, true));
    }
    
    public function testGetTotalSize(): void
    {
        $payload = ['message' => 'test'];
        
        $block = new Block(
            timestamp: 123,
            previousHash: str_repeat("\x00", 32),
            payload: $payload,
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
        
        $size = $block->getTotalSize();
        $expectedSize = Block::MAGIC_LENGTH + Block::LEN_SIZE + Block::TS_SIZE 
            + Block::PREV_SIZE + Block::PLEN_SIZE + strlen($block->getPayloadJson())
            + Block::PUB_SIZE + Block::SIG_SIZE + Block::HASH_SIZE;
        
        $this->assertSame($expectedSize, $size);
    }
    
    public function testBlockIsReadonly(): void
    {
        $block = new Block(
            timestamp: 123,
            previousHash: str_repeat("\x00", 32),
            payload: ['test' => 'data'],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
        
        $reflection = new \ReflectionClass($block);
        $this->assertTrue($reflection->isReadOnly());
    }
}

