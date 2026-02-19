<?php

declare(strict_types=1);

namespace Npt\Controller;

use Npt\Dto\SearchRequest;
use Npt\Repository\SearchEngine;

/**
 * Controller для команды search
 */
final class SearchController
{
    public function __construct(
        private readonly SearchEngine $searchEngine
    ) {
    }

    public function execute(SearchRequest $request): void
    {
        try {
            $count = 0;
            $criteria = $request->toCriteria();
            
            if (empty($criteria)) {
                echo "No search criteria specified\n";
                return;
            }
            
            foreach ($this->searchEngine->search($criteria) as $index => $block) {
                echo "=== Block #{$index} ===\n";
                echo "Timestamp: {$block->timestamp}\n";
                echo "Hash: " . bin2hex($block->hash) . "\n";
                echo "Payload: " . json_encode($block->payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
                echo "\n";
                
                $count++;
            }
            
            if ($count === 0) {
                echo "No blocks found matching criteria\n";
            } else {
                echo "Total: {$count} block(s) found\n";
            }
        } catch (\RuntimeException $e) {
            throw new \RuntimeException("Failed to search blocks: {$e->getMessage()}");
        }
    }
}

