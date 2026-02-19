<?php

declare(strict_types=1);

namespace Npt\Tests\Unit\Domain;

use Npt\Domain\Block;
use Npt\Domain\BlockEncoder;
use PHPUnit\Framework\TestCase;

final class BlockEncoderTest extends TestCase
{
    private BlockEncoder $encoder;
    
    protected function setUp(): void
    {
        $this->encoder = new BlockEncoder();
    }
    
    public function testEncodeBlock(): void
    {
        $block = $this->createTestBlock();
        $binary = $this->encoder->encode($block);
        
        // Проверяем MAGIC
        $this->assertStringStartsWith(Block::MAGIC, $binary);
        
        // Проверяем минимальную длину
        $minSize = Block::MAGIC_LENGTH + Block::LEN_SIZE + Block::TS_SIZE 
            + Block::PREV_SIZE + Block::PLEN_SIZE + Block::PUB_SIZE 
            + Block::SIG_SIZE + Block::HASH_SIZE;
        $this->assertGreaterThanOrEqual($minSize, strlen($binary));
    }
    
    public function testEncodedBinaryStructure(): void
    {
        $timestamp = 1234567890123456789;
        $previousHash = str_repeat("\xAA", 32);
        $payload = ['test' => 'data'];
        $publicKey = str_repeat("\xBB", 32);
        $signature = str_repeat("\xCC", 64);
        $hash = str_repeat("\xDD", 32);
        
        $block = new Block(
            timestamp: $timestamp,
            previousHash: $previousHash,
            payload: $payload,
            publicKey: $publicKey,
            signature: $signature,
            hash: $hash
        );
        
        $binary = $this->encoder->encode($block);
        
        // Проверяем MAGIC
        $magic = substr($binary, 0, 6);
        $this->assertSame('NOVIJ1', $magic);
        
        // Проверяем TS
        $tsData = substr($binary, 10, 8);
        $tsDecoded = unpack('J', $tsData)[1];
        $this->assertSame($timestamp, $tsDecoded);
        
        // Проверяем PREV
        $prev = substr($binary, 18, 32);
        $this->assertSame($previousHash, $prev);
        
        // Проверяем PUB
        $payloadJson = $block->getPayloadJson();
        $pubOffset = 50 + 4 + strlen($payloadJson);
        $pub = substr($binary, $pubOffset, 32);
        $this->assertSame($publicKey, $pub);
    }
    
    public function testEncodeForSigning(): void
    {
        $timestamp = 1234567890;
        $previousHash = random_bytes(32);
        $payloadJson = '{"test":"data"}';
        
        $data = $this->encoder->encodeForSigning($timestamp, $previousHash, $payloadJson);
        
        // Должно быть: 8 (TS) + 32 (PREV) + strlen(payload)
        $expectedLength = 8 + 32 + strlen($payloadJson);
        $this->assertSame($expectedLength, strlen($data));
    }
    
    public function testEncodeForHashing(): void
    {
        $timestamp = 1234567890;
        $previousHash = random_bytes(32);
        $payloadJson = '{"test":"data"}';
        $publicKey = random_bytes(32);
        $signature = random_bytes(64);
        
        $data = $this->encoder->encodeForHashing(
            $timestamp,
            $previousHash,
            $payloadJson,
            $publicKey,
            $signature
        );
        
        // Должно включать: LEN + TS + PREV + PLEN + PAYLOAD + PUB + SIG
        $expectedLength = 4 + 8 + 32 + 4 + strlen($payloadJson) + 32 + 64;
        $this->assertSame($expectedLength, strlen($data));
        
        // Проверяем что начинается с LEN (4 байта)
        $len = unpack('N', substr($data, 0, 4))[1];
        $this->assertGreaterThan(0, $len);
    }
    
    private function createTestBlock(): Block
    {
        return new Block(
            timestamp: hrtime(as_number: true),
            previousHash: random_bytes(32),
            payload: ['message' => 'test'],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
    }
}

