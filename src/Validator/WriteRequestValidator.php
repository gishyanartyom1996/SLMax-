<?php

declare(strict_types=1);

namespace Npt\Validator;

use Npt\Dto\WriteRequest;

/**
 * Валидатор для команды write
 */
final class WriteRequestValidator
{
    /**
     * @param array<string> $args
     */
    public function validate(array $args): WriteRequest
    {
        $stdin = false;
        
        foreach ($args as $arg) {
            if ($arg === '--stdin') {
                $stdin = true;
            }
        }
        
        if (!$stdin) {
            throw new \InvalidArgumentException('--stdin flag is required for write command');
        }
        
        return new WriteRequest(stdin: $stdin);
    }
}

