<?php

declare(strict_types=1);

namespace Npt\Controller;

use Npt\Dto\ReadRequest;
use Npt\Repository\LogReader;

/**
 * Controller для команды read
 */
final class ReadController
{
    public function __construct(
        private readonly LogReader $reader
    ) {
    }

    public function execute(ReadRequest $request): void
    {
        try {
            $count = 0;
            
            foreach ($this->reader->read($request->from, $request->limit) as $index => $block) {
                echo "=== Block #{$index} ===\n";
                echo "Timestamp: {$block->timestamp}\n";
                echo "Previous Hash: " . ($request->hex ? bin2hex($block->previousHash) : '[binary]') . "\n";
                echo "Public Key: " . ($request->hex ? bin2hex($block->publicKey) : '[binary]') . "\n";
                echo "Signature: " . ($request->hex ? bin2hex($block->signature) : '[binary]') . "\n";
                echo "Hash: " . ($request->hex ? bin2hex($block->hash) : '[binary]') . "\n";
                echo "Payload: " . json_encode($block->payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
                echo "\n";
                
                $count++;
            }
            
            if ($count === 0) {
                echo "No blocks found\n";
            } else {
                echo "Total: {$count} block(s)\n";
            }
        } catch (\RuntimeException $e) {
            throw new \RuntimeException("Failed to read blocks: {$e->getMessage()}");
        }
    }
}

