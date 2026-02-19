<?php

declare(strict_types=1);

namespace Npt\Tests\Unit\Service;

use Npt\Service\GeneratorService;
use Npt\Service\WriteServiceInterface;
use PHPUnit\Framework\TestCase;

final class GeneratorServiceTest extends TestCase
{
    public function testGenerateRandomCallsWriteServiceCorrectNumberOfTimes(): void
    {
        // Arrange: создаем мок WriteService
        $writeService = $this->createMock(WriteServiceInterface::class);
        
        // Ожидаем что write будет вызван ровно 5 раз
        $writeService->expects($this->exactly(5))
            ->method('write')
            ->with($this->callback(function ($payload) {
                // Проверяем структуру payload
                return is_array($payload)
                    && isset($payload['id'])
                    && isset($payload['message'])
                    && isset($payload['timestamp'])
                    && isset($payload['random']);
            }));
        
        // Act
        $service = new GeneratorService($writeService);
        $service->generateRandom(5);
    }
    
    public function testGenerateRandomThrowsExceptionForInvalidCount(): void
    {
        // Arrange
        $writeService = $this->createMock(WriteServiceInterface::class);
        
        // write НЕ должен вызываться
        $writeService->expects($this->never())->method('write');
        
        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Count must be positive');
        
        // Act
        $service = new GeneratorService($writeService);
        $service->generateRandom(0);
    }
    
    public function testGenerateFromTemplateCallsWriteWithTemplateData(): void
    {
        // Arrange
        $writeService = $this->createMock(WriteServiceInterface::class);
        
        $templatePath = TEST_TMP_DIR . '/template_' . uniqid() . '.json';
        $template = ['type' => 'test', 'service' => 'api'];
        file_put_contents($templatePath, json_encode($template));
        
        // Проверяем что write вызывается с данными шаблона + _index
        $writeService->expects($this->exactly(3))
            ->method('write')
            ->with($this->callback(function ($payload) use ($template) {
                return $payload['type'] === $template['type']
                    && $payload['service'] === $template['service']
                    && isset($payload['_index']);
            }));
        
        // Act
        $service = new GeneratorService($writeService);
        $service->generateFromTemplate(3, $templatePath);
        
        // Cleanup
        unlink($templatePath);
    }
    
    public function testGenerateFromTemplateThrowsExceptionForMissingFile(): void
    {
        // Arrange
        $writeService = $this->createMock(WriteServiceInterface::class);
        
        $writeService->expects($this->never())->method('write');
        
        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Template file not found');
        
        // Act
        $service = new GeneratorService($writeService);
        $service->generateFromTemplate(3, '/nonexistent/template.json');
    }
    
    public function testGenerateFromTemplateThrowsExceptionForInvalidJson(): void
    {
        // Arrange
        $writeService = $this->createMock(WriteServiceInterface::class);
        
        $templatePath = TEST_TMP_DIR . '/invalid_' . uniqid() . '.json';
        file_put_contents($templatePath, '{invalid json}');
        
        $writeService->expects($this->never())->method('write');
        
        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid JSON template');
        
        // Act
        $service = new GeneratorService($writeService);
        $service->generateFromTemplate(3, $templatePath);
        
        // Cleanup
        unlink($templatePath);
    }
    
    public function testGenerateRandomCreatesUniquePayloads(): void
    {
        // Arrange
        $writeService = $this->createMock(WriteServiceInterface::class);
        
        $payloads = [];
        
        $writeService->expects($this->exactly(3))
            ->method('write')
            ->willReturnCallback(function ($payload) use (&$payloads) {
                $payloads[] = $payload;
            });
        
        // Act
        $service = new GeneratorService($writeService);
        $service->generateRandom(3);
        
        // Assert: все payload должны быть уникальными
        $this->assertCount(3, $payloads);
        $this->assertNotSame($payloads[0]['id'], $payloads[1]['id']);
        $this->assertNotSame($payloads[1]['id'], $payloads[2]['id']);
    }
}

