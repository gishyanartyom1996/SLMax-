<?php

declare(strict_types=1);

namespace Npt\Controller;

use Npt\Dto\InitRequest;
use Npt\Service\InitService;

/**
 * Controller для команды init
 */
final class InitController
{
    public function __construct(
        private readonly InitService $service
    ) {
    }

    public function execute(InitRequest $request): void
    {
        try {
            $this->service->initialize();
            echo "✓ Log initialized successfully\n";
            echo "✓ Keys generated in keys/\n";
            echo "✓ Allowlist created\n";
        } catch (\RuntimeException $e) {
            throw new \RuntimeException("Failed to initialize: {$e->getMessage()}");
        }
    }
}

