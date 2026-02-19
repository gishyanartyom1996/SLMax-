<?php

declare(strict_types=1);

namespace Npt\Controller;

use Npt\Dto\WriteRequest;
use Npt\Service\WriteService;

/**
 * Controller для команды write
 */
final class WriteController
{
    public function __construct(
        private readonly WriteService $service
    ) {
    }

    public function execute(WriteRequest $request): void
    {
        if (!$request->stdin) {
            throw new \RuntimeException('Only --stdin mode is supported');
        }
        
        // Читаем JSON из stdin
        $input = stream_get_contents(STDIN);
        
        if ($input === false || $input === '') {
            throw new \RuntimeException('Failed to read from stdin');
        }
        
        try {
            $payload = json_decode($input, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException("Invalid JSON input: {$e->getMessage()}");
        }
        
        if (!is_array($payload)) {
            throw new \RuntimeException('Input must be a JSON object');
        }
        
        try {
            $this->service->write($payload);
            echo "✓ Block written successfully\n";
        } catch (\RuntimeException $e) {
            throw new \RuntimeException("Failed to write block: {$e->getMessage()}");
        }
    }
}

