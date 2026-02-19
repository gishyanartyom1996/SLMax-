<?php

declare(strict_types=1);

namespace Npt\Tests\Unit\Domain;

use Npt\Domain\Block;
use Npt\Domain\BlockEncoder;
use Npt\Domain\BlockHasher;
use PHPUnit\Framework\TestCase;

final class BlockHasherTest extends TestCase
{
    private BlockHasher $hasher;
    
    protected function setUp(): void
    {
        $this->hasher = new BlockHasher();
    }
    
    public function testHash(): void
    {
        $data = 'test data';
        $hash = $this->hasher->hash($data);
        
        $this->assertSame(32, strlen($hash));
        
        // Проверяем что хеш детерминирован
        $hash2 = $this->hasher->hash($data);
        $this->assertSame($hash, $hash2);
        
        // Проверяем что разные данные дают разные хеши
        $hash3 = $this->hasher->hash('other data');
        $this->assertNotSame($hash, $hash3);
    }
    
    public function testHashBlock(): void
    {
        $encoder = new BlockEncoder();
        
        $block = new Block(
            timestamp: 1234567890,
            previousHash: random_bytes(32),
            payload: ['test' => 'data'],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32) // Временный хеш
        );
        
        $computedHash = $this->hasher->hashBlock($block, $encoder);
        
        $this->assertSame(32, strlen($computedHash));
    }
    
    public function testVerifyBlockHashSuccess(): void
    {
        $encoder = new BlockEncoder();
        
        // Создаем блок с правильным хешем
        $tempBlock = new Block(
            timestamp: 1234567890,
            previousHash: random_bytes(32),
            payload: ['test' => 'data'],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: str_repeat("\x00", 32)
        );
        
        $correctHash = $this->hasher->hashBlock($tempBlock, $encoder);
        
        $block = new Block(
            timestamp: $tempBlock->timestamp,
            previousHash: $tempBlock->previousHash,
            payload: $tempBlock->payload,
            publicKey: $tempBlock->publicKey,
            signature: $tempBlock->signature,
            hash: $correctHash
        );
        
        $this->assertTrue($this->hasher->verifyBlockHash($block, $encoder));
    }
    
    public function testVerifyBlockHashFailure(): void
    {
        $encoder = new BlockEncoder();
        
        $block = new Block(
            timestamp: 1234567890,
            previousHash: random_bytes(32),
            payload: ['test' => 'data'],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32) // Неправильный хеш
        );
        
        $this->assertFalse($this->hasher->verifyBlockHash($block, $encoder));
    }
    
    public function testHashIsDeterministic(): void
    {
        $encoder = new BlockEncoder();
        
        $publicKey = random_bytes(32);
        $signature = random_bytes(64);
        $previousHash = random_bytes(32);
        
        $block1 = new Block(
            timestamp: 1234567890,
            previousHash: $previousHash,
            payload: ['test' => 'data'],
            publicKey: $publicKey,
            signature: $signature,
            hash: str_repeat("\x00", 32)
        );
        
        $block2 = new Block(
            timestamp: 1234567890,
            previousHash: $previousHash,
            payload: ['test' => 'data'],
            publicKey: $publicKey,
            signature: $signature,
            hash: str_repeat("\x00", 32)
        );
        
        $hash1 = $this->hasher->hashBlock($block1, $encoder);
        $hash2 = $this->hasher->hashBlock($block2, $encoder);
        
        $this->assertSame($hash1, $hash2);
    }
    
    public function testDifferentDataProducesDifferentHash(): void
    {
        $encoder = new BlockEncoder();
        
        $block1 = new Block(
            timestamp: 1234567890,
            previousHash: random_bytes(32),
            payload: ['message' => 'first'],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: str_repeat("\x00", 32)
        );
        
        $block2 = new Block(
            timestamp: 1234567890,
            previousHash: $block1->previousHash,
            payload: ['message' => 'second'],
            publicKey: $block1->publicKey,
            signature: $block1->signature,
            hash: str_repeat("\x00", 32)
        );
        
        $hash1 = $this->hasher->hashBlock($block1, $encoder);
        $hash2 = $this->hasher->hashBlock($block2, $encoder);
        
        $this->assertNotSame($hash1, $hash2);
    }
}

