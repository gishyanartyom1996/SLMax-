<?php

declare(strict_types=1);

namespace Npt\Tests\Integration\Repository;

use Npt\Domain\Block;
use Npt\Domain\BlockEncoder;
use Npt\Domain\BlockHasher;
use Npt\Domain\BlockSigner;
use Npt\Repository\LogWriter;
use Npt\Repository\LogReader;
use Npt\Repository\LogVerifier;
use PHPUnit\Framework\TestCase;

final class LogIntegrationTest extends TestCase
{
    private string $testDir;
    private LogWriter $writer;
    private LogReader $reader;
    private LogVerifier $verifier;
    private BlockEncoder $encoder;
    private BlockHasher $hasher;
    private BlockSigner $signer;
    
    protected function setUp(): void
    {
        $this->testDir = TEST_TMP_DIR . '/log_' . uniqid();
        mkdir($this->testDir, 0777, true);
        
        $this->encoder = new BlockEncoder();
        $this->hasher = new BlockHasher();
        $this->signer = new BlockSigner();
        
        $this->writer = new LogWriter($this->testDir, $this->encoder);
        $this->reader = new LogReader($this->testDir);
        $this->verifier = new LogVerifier(
            $this->testDir,
            $this->hasher,
            $this->signer,
            $this->encoder
        );
    }
    
    protected function tearDown(): void
    {
        cleanupTestFiles($this->testDir);
        if (is_dir($this->testDir)) {
            rmdir($this->testDir);
        }
    }
    
    public function testWriteAndRead(): void
    {
        $this->writer->createLog();
        
        $blocks = $this->createTestBlocks(3);
        
        foreach ($blocks as $block) {
            $this->writer->append($block);
        }
        
        $readBlocks = iterator_to_array($this->reader->readAll());
        
        $this->assertCount(3, $readBlocks);
        
        for ($i = 0; $i < 3; $i++) {
            $this->assertSame($blocks[$i]->timestamp, $readBlocks[$i]->timestamp);
            $this->assertSame($blocks[$i]->payload, $readBlocks[$i]->payload);
        }
    }
    
    public function testReadWithOffsetAndLimit(): void
    {
        $this->writer->createLog();
        
        $blocks = $this->createTestBlocks(10);
        
        foreach ($blocks as $block) {
            $this->writer->append($block);
        }
        
        $readBlocks = iterator_to_array($this->reader->read(offset: 3, limit: 2));
        
        $this->assertCount(2, $readBlocks);
        $this->assertArrayHasKey(3, $readBlocks);
        $this->assertArrayHasKey(4, $readBlocks);
    }
    
    public function testCount(): void
    {
        $this->writer->createLog();
        
        $this->assertSame(0, $this->reader->count());
        
        $blocks = $this->createTestBlocks(5);
        
        foreach ($blocks as $block) {
            $this->writer->append($block);
        }
        
        $this->assertSame(5, $this->reader->count());
    }
    
    public function testGetLastBlockHash(): void
    {
        $this->writer->createLog();
        
        // Лог пуст, должен вернуть null-байты
        $lastHash = $this->writer->getLastBlockHash();
        $this->assertSame(str_repeat("\x00", 32), $lastHash);
        
        // Добавляем блок
        $block = $this->createTestBlocks(1)[0];
        $this->writer->append($block);
        
        // Должен вернуть хеш блока
        $lastHash = $this->writer->getLastBlockHash();
        $this->assertSame($block->hash, $lastHash);
    }
    
    public function testVerifyValidLog(): void
    {
        $this->writer->createLog();
        
        $blocks = $this->createValidChainedBlocks(5);
        
        foreach ($blocks as $block) {
            $this->writer->append($block);
        }
        
        $result = $this->verifier->verify();
        
        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
    }
    
    public function testVerifyDetectsInvalidHash(): void
    {
        $this->writer->createLog();
        
        // Создаем блок с неправильным хешем
        $block = new Block(
            timestamp: hrtime(as_number: true),
            previousHash: str_repeat("\x00", 32),
            payload: ['test' => 'data'],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32) // Неправильный хеш
        );
        
        $this->writer->append($block);
        
        $result = $this->verifier->verify();
        
        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['errors']);
        $this->assertSame('invalid_hash', $result['errors'][0]['type']);
    }
    
    public function testVerifyDetectsBrokenChain(): void
    {
        $this->writer->createLog();
        
        $blocks = $this->createValidChainedBlocks(2);
        
        $this->writer->append($blocks[0]);
        
        // Второй блок с неправильным PREV
        $brokenBlock = new Block(
            timestamp: $blocks[1]->timestamp,
            previousHash: random_bytes(32), // Неправильный PREV
            payload: $blocks[1]->payload,
            publicKey: $blocks[1]->publicKey,
            signature: $blocks[1]->signature,
            hash: $blocks[1]->hash
        );
        
        $this->writer->append($brokenBlock);
        
        $result = $this->verifier->verify();
        
        $this->assertFalse($result['valid']);
        
        $brokenChainError = array_filter($result['errors'], fn($e) => $e['type'] === 'broken_chain');
        $this->assertNotEmpty($brokenChainError);
    }
    
    public function testEmptyLog(): void
    {
        $this->writer->createLog();
        
        $blocks = iterator_to_array($this->reader->readAll());
        $this->assertEmpty($blocks);
        
        $count = $this->reader->count();
        $this->assertSame(0, $count);
    }
    
    private function createTestBlocks(int $count): array
    {
        $blocks = [];
        
        for ($i = 0; $i < $count; $i++) {
            $blocks[] = new Block(
                timestamp: hrtime(as_number: true) + $i,
                previousHash: random_bytes(32),
                payload: ['id' => $i, 'message' => "test $i"],
                publicKey: random_bytes(32),
                signature: random_bytes(64),
                hash: random_bytes(32)
            );
        }
        
        return $blocks;
    }
    
    private function createValidChainedBlocks(int $count): array
    {
        $blocks = [];
        $keyPair = sodium_crypto_sign_keypair();
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        $publicKey = sodium_crypto_sign_publickey($keyPair);
        $previousHash = str_repeat("\x00", 32);
        
        for ($i = 0; $i < $count; $i++) {
            $timestamp = hrtime(as_number: true) + $i * 1000;
            $payload = ['id' => $i];
            $payloadJson = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            
            $signature = $this->signer->sign($timestamp, $previousHash, $payloadJson, $secretKey);
            
            $tempBlock = new Block(
                timestamp: $timestamp,
                previousHash: $previousHash,
                payload: $payload,
                publicKey: $publicKey,
                signature: $signature,
                hash: str_repeat("\x00", 32)
            );
            
            $hash = $this->hasher->hashBlock($tempBlock, $this->encoder);
            
            $block = new Block(
                timestamp: $timestamp,
                previousHash: $previousHash,
                payload: $payload,
                publicKey: $publicKey,
                signature: $signature,
                hash: $hash
            );
            
            $blocks[] = $block;
            $previousHash = $hash;
        }
        
        return $blocks;
    }
}

