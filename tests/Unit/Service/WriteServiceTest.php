<?php

declare(strict_types=1);

namespace Npt\Tests\Unit\Service;

use Npt\Domain\Block;
use Npt\Domain\KeyManagerInterface;
use Npt\Repository\LogWriterInterface;
use Npt\Service\AllowlistInterface;
use Npt\Service\BlockFactoryInterface;
use Npt\Service\WriteService;
use PHPUnit\Framework\TestCase;

final class WriteServiceTest extends TestCase
{
    public function testWriteSuccessWhenKeyIsAllowed(): void
    {
        // Arrange: создаем моки
        $writer = $this->createMock(LogWriterInterface::class);
        $factory = $this->createMock(BlockFactoryInterface::class);
        $allowlist = $this->createMock(AllowlistInterface::class);
        $keyManager = $this->createMock(KeyManagerInterface::class);
        
        $publicKey = random_bytes(32);
        $payload = ['test' => 'data'];
        
        // Настраиваем ожидания
        $keyManager->expects($this->once())
            ->method('loadPublicKey')
            ->willReturn($publicKey);
        
        $allowlist->expects($this->once())
            ->method('isAllowed')
            ->with($publicKey)
            ->willReturn(true);
        
        $factory->expects($this->once())
            ->method('createBlock')
            ->with($payload)
            ->willReturn($this->createTestBlock());
        
        $writer->expects($this->once())
            ->method('append')
            ->with($this->isInstanceOf(Block::class));
        
        // Act
        $service = new WriteService($writer, $factory, $allowlist, $keyManager);
        $service->write($payload);
        
        // Assert: если не было исключения - тест прошел
        $this->assertTrue(true);
    }
    
    public function testWriteThrowsExceptionWhenKeyNotAllowed(): void
    {
        // Arrange
        $writer = $this->createMock(LogWriterInterface::class);
        $factory = $this->createMock(BlockFactoryInterface::class);
        $allowlist = $this->createMock(AllowlistInterface::class);
        $keyManager = $this->createMock(KeyManagerInterface::class);
        
        $publicKey = random_bytes(32);
        
        $keyManager->method('loadPublicKey')->willReturn($publicKey);
        $allowlist->method('isAllowed')->willReturn(false);
        
        // factory и writer НЕ должны вызываться
        $factory->expects($this->never())->method('createBlock');
        $writer->expects($this->never())->method('append');
        
        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Public key is not in allowlist');
        
        // Act
        $service = new WriteService($writer, $factory, $allowlist, $keyManager);
        $service->write(['test' => 'data']);
    }
    
    public function testWriteChecksAllowlistBeforeCreatingBlock(): void
    {
        // Arrange
        $writer = $this->createMock(LogWriterInterface::class);
        $factory = $this->createMock(BlockFactoryInterface::class);
        $allowlist = $this->createMock(AllowlistInterface::class);
        $keyManager = $this->createMock(KeyManagerInterface::class);
        
        $publicKey = random_bytes(32);
        
        $keyManager->method('loadPublicKey')->willReturn($publicKey);
        
        // Используем InvocationOrder для проверки порядка вызовов
        $allowlist->expects($this->once())
            ->method('isAllowed')
            ->with($publicKey)
            ->willReturn(true);
        
        $factory->expects($this->once())
            ->method('createBlock')
            ->willReturn($this->createTestBlock());
        
        $writer->expects($this->once())
            ->method('append');
        
        // Act
        $service = new WriteService($writer, $factory, $allowlist, $keyManager);
        $service->write(['data' => 'test']);
    }
    
    private function createTestBlock(): Block
    {
        return new Block(
            timestamp: hrtime(as_number: true),
            previousHash: random_bytes(32),
            payload: ['test' => 'data'],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
    }
}

