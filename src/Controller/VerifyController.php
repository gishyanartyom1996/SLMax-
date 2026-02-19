<?php

declare(strict_types=1);

namespace Npt\Controller;

use Npt\Dto\VerifyRequest;
use Npt\Repository\LogVerifier;

/**
 * Controller для команды verify
 */
final class VerifyController
{
    public function __construct(
        private readonly LogVerifier $verifier
    ) {
    }

    public function execute(VerifyRequest $request): void
    {
        echo "Verifying log...\n";
        
        try {
            $result = $this->verifier->verify();
            
            if ($result['valid']) {
                echo "✓ Log is valid\n";
            } else {
                echo "✗ Log verification failed\n\n";
                
                foreach ($result['errors'] as $error) {
                    echo "Block #{$error['block']} at offset {$error['offset']}:\n";
                    echo "  Type: {$error['type']}\n";
                    echo "  Message: {$error['message']}\n";
                    echo "\n";
                }
                
                exit(1);
            }
        } catch (\RuntimeException $e) {
            throw new \RuntimeException("Failed to verify log: {$e->getMessage()}");
        }
    }
}

