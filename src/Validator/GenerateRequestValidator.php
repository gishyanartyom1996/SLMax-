<?php

declare(strict_types=1);

namespace Npt\Validator;

use Npt\Dto\GenerateRequest;

/**
 * Валидатор для команды generate
 */
final class GenerateRequestValidator
{
    /**
     * @param array<string> $args
     */
    public function validate(array $args): GenerateRequest
    {
        $count = null;
        $templatePath = null;
        $random = false;
        
        for ($i = 0; $i < count($args); $i++) {
            $arg = $args[$i];
            
            if ($arg === '--count') {
                if (!isset($args[$i + 1])) {
                    throw new \InvalidArgumentException('--count requires a value');
                }
                
                $count = filter_var($args[$i + 1], FILTER_VALIDATE_INT);
                if ($count === false || $count <= 0) {
                    throw new \InvalidArgumentException('--count must be a positive integer');
                }
                
                $i++;
            } elseif ($arg === '--template') {
                if (!isset($args[$i + 1])) {
                    throw new \InvalidArgumentException('--template requires a value');
                }
                
                $templatePath = $args[$i + 1];
                $i++;
            } elseif ($arg === '--random') {
                $random = true;
            }
        }
        
        if ($count === null) {
            throw new \InvalidArgumentException('--count is required');
        }
        
        if ($random && $templatePath !== null) {
            throw new \InvalidArgumentException('Cannot use both --random and --template');
        }
        
        if (!$random && $templatePath === null) {
            $random = true; // По умолчанию random
        }
        
        return new GenerateRequest(
            count: $count,
            random: $random,
            templatePath: $templatePath
        );
    }
}

