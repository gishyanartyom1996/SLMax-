<?php

declare(strict_types=1);

namespace Npt\Validator;

use Npt\Dto\ReadRequest;

/**
 * Валидатор для команды read
 */
final class ReadRequestValidator
{
    /**
     * @param array<string> $args
     */
    public function validate(array $args): ReadRequest
    {
        $from = 0;
        $limit = null;
        $hex = false;
        
        for ($i = 0; $i < count($args); $i++) {
            $arg = $args[$i];
            
            if ($arg === '--from') {
                if (!isset($args[$i + 1])) {
                    throw new \InvalidArgumentException('--from requires a value');
                }
                
                $from = filter_var($args[$i + 1], FILTER_VALIDATE_INT);
                if ($from === false || $from < 0) {
                    throw new \InvalidArgumentException('--from must be a non-negative integer');
                }
                
                $i++;
            } elseif ($arg === '--limit') {
                if (!isset($args[$i + 1])) {
                    throw new \InvalidArgumentException('--limit requires a value');
                }
                
                $limit = filter_var($args[$i + 1], FILTER_VALIDATE_INT);
                if ($limit === false || $limit <= 0) {
                    throw new \InvalidArgumentException('--limit must be a positive integer');
                }
                
                $i++;
            } elseif ($arg === '--hex') {
                $hex = true;
            }
        }
        
        return new ReadRequest(
            from: $from,
            limit: $limit,
            hex: $hex
        );
    }
}

