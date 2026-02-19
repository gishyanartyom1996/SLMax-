<?php

declare(strict_types=1);

namespace Npt\Controller;

use Npt\Dto\GenerateRequest;
use Npt\Service\GeneratorService;

/**
 * Controller для команды generate
 */
final class GenerateController
{
    public function __construct(
        private readonly GeneratorService $service
    ) {
    }

    public function execute(GenerateRequest $request): void
    {
        try {
            if ($request->random) {
                $this->service->generateRandom($request->count);
                echo "✓ Generated {$request->count} random blocks\n";
            } elseif ($request->templatePath !== null) {
                $this->service->generateFromTemplate($request->count, $request->templatePath);
                echo "✓ Generated {$request->count} blocks from template\n";
            } else {
                throw new \RuntimeException('Either --random or --template must be specified');
            }
        } catch (\RuntimeException $e) {
            throw new \RuntimeException("Failed to generate blocks: {$e->getMessage()}");
        }
    }
}

