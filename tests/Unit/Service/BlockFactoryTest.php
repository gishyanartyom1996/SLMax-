<?php

declare(strict_types=1);

namespace Npt\Tests\Unit\Service;

use Npt\Domain\Block;
use Npt\Domain\BlockEncoder;
use Npt\Domain\BlockHasher;
use Npt\Domain\BlockSigner;
use Npt\Domain\KeyManagerInterface;
use Npt\Repository\LogWriterInterface;
use Npt\Service\BlockFactory;
use PHPUnit\Framework\TestCase;

final class BlockFactoryTest extends TestCase
{
    public function testCreateBlock(): void
    {
        // Arrange: создаем моки для Service/Repository layer, реальные объекты для Domain
        $writer = $this->createMock(LogWriterInterface::class);
        $keyManager = $this->createMock(KeyManagerInterface::class);
        
        // Domain layer - используем реальные объекты (не мокируем final классы)
        $hasher = new BlockHasher();
        $signer = new BlockSigner();
        $encoder = new BlockEncoder();
        
        $previousHash = str_repeat("\x00", 32);
        $keyPair = sodium_crypto_sign_keypair();
        $publicKey = sodium_crypto_sign_publickey($keyPair);
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        
        // Настраиваем ожидания для моков
        $writer->expects($this->once())
            ->method('getLastBlockHash')
            ->willReturn($previousHash);
        
        $keyManager->expects($this->once())
            ->method('loadSecretKey')
            ->willReturn($secretKey);
        
        $keyManager->expects($this->once())
            ->method('loadPublicKey')
            ->willReturn($publicKey);
        
        // Act: создаем блок
        $factory = new BlockFactory($writer, $hasher, $signer, $encoder, $keyManager);
        $block = $factory->createBlock(['test' => 'data']);
        
        // Assert
        $this->assertInstanceOf(Block::class, $block);
        $this->assertSame($previousHash, $block->previousHash);
        $this->assertSame($publicKey, $block->publicKey);
        $this->assertSame(['test' => 'data'], $block->payload);
        $this->assertSame(64, strlen($block->signature));
        $this->assertSame(32, strlen($block->hash));
        
        // Проверяем что подпись валидна
        $this->assertTrue($signer->verify($block));
    }
    
    public function testCreateBlockUsesCorrectTimestamp(): void
    {
        // Arrange
        $writer = $this->createMock(LogWriterInterface::class);
        $keyManager = $this->createMock(KeyManagerInterface::class);
        
        // Реальные объекты Domain layer
        $hasher = new BlockHasher();
        $signer = new BlockSigner();
        $encoder = new BlockEncoder();
        
        $keyPair = sodium_crypto_sign_keypair();
        $publicKey = sodium_crypto_sign_publickey($keyPair);
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        
        $writer->method('getLastBlockHash')->willReturn(str_repeat("\x00", 32));
        $keyManager->method('loadSecretKey')->willReturn($secretKey);
        $keyManager->method('loadPublicKey')->willReturn($publicKey);
        
        $timeBefore = hrtime(as_number: true);
        
        // Act
        $factory = new BlockFactory($writer, $hasher, $signer, $encoder, $keyManager);
        $block = $factory->createBlock(['test' => 'data']);
        
        $timeAfter = hrtime(as_number: true);
        
        // Assert: timestamp должен быть между timeBefore и timeAfter
        $this->assertGreaterThanOrEqual($timeBefore, $block->timestamp);
        $this->assertLessThanOrEqual($timeAfter, $block->timestamp);
    }
    
    public function testCreateBlockGeneratesValidHash(): void
    {
        // Arrange
        $writer = $this->createMock(LogWriterInterface::class);
        $keyManager = $this->createMock(KeyManagerInterface::class);
        
        // Реальные объекты Domain layer
        $hasher = new BlockHasher();
        $signer = new BlockSigner();
        $encoder = new BlockEncoder();
        
        $keyPair = sodium_crypto_sign_keypair();
        $publicKey = sodium_crypto_sign_publickey($keyPair);
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        
        $writer->method('getLastBlockHash')->willReturn(str_repeat("\x00", 32));
        $keyManager->method('loadSecretKey')->willReturn($secretKey);
        $keyManager->method('loadPublicKey')->willReturn($publicKey);
        
        // Act
        $factory = new BlockFactory($writer, $hasher, $signer, $encoder, $keyManager);
        $block = $factory->createBlock(['message' => 'test']);
        
        // Assert: проверяем что хеш блока корректный
        $recomputedHash = $hasher->hashBlock($block, $encoder);
        $this->assertSame($block->hash, $recomputedHash);
    }
}

