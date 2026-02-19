<?php

declare(strict_types=1);

namespace Npt\Service;

/**
 * Генератор тестовых данных
 */
final class GeneratorService
{
    public function __construct(
        private readonly WriteServiceInterface $writeService
    ) {
    }

    /**
     * Генерирует N блоков с случайными данными
     */
    public function generateRandom(int $count): void
    {
        if ($count <= 0) {
            throw new \InvalidArgumentException('Count must be positive');
        }
        
        for ($i = 0; $i < $count; $i++) {
            $payload = [
                'id' => $i + 1,
                'message' => 'Random message ' . bin2hex(random_bytes(8)),
                'timestamp' => time(),
                'random' => random_int(1, 1000000),
            ];
            
            $this->writeService->write($payload);
        }
    }

    /**
     * Генерирует N блоков на основе шаблона
     */
    public function generateFromTemplate(int $count, string $templatePath): void
    {
        if ($count <= 0) {
            throw new \InvalidArgumentException('Count must be positive');
        }
        
        if (!file_exists($templatePath)) {
            throw new \RuntimeException("Template file not found: {$templatePath}");
        }
        
        $templateContent = file_get_contents($templatePath);
        if ($templateContent === false) {
            throw new \RuntimeException("Failed to read template file: {$templatePath}");
        }
        
        try {
            $template = json_decode($templateContent, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException("Invalid JSON template: {$e->getMessage()}");
        }
        
        if (!is_array($template)) {
            throw new \RuntimeException('Template must be a JSON object');
        }
        
        for ($i = 0; $i < $count; $i++) {
            $payload = $template;
            $payload['_index'] = $i + 1;
            
            $this->writeService->write($payload);
        }
    }
}

