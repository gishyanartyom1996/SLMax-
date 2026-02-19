<?php

declare(strict_types=1);

namespace Npt\Controller;

use Npt\Dto\ExportRequest;
use Npt\Repository\LogReader;

/**
 * Controller для команды export
 */
final class ExportController
{
    public function __construct(
        private readonly LogReader $reader
    ) {
    }

    public function execute(ExportRequest $request): void
    {
        try {
            $blocks = [];
            
            foreach ($this->reader->readAll() as $index => $block) {
                $blocks[] = [
                    'index' => $index,
                    'timestamp' => $block->timestamp,
                    'previousHash' => bin2hex($block->previousHash),
                    'publicKey' => bin2hex($block->publicKey),
                    'signature' => bin2hex($block->signature),
                    'hash' => bin2hex($block->hash),
                    'payload' => $block->payload,
                ];
            }
            
            echo json_encode($blocks, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            echo "\n";
        } catch (\RuntimeException $e) {
            throw new \RuntimeException("Failed to export blocks: {$e->getMessage()}");
        }
    }
}

