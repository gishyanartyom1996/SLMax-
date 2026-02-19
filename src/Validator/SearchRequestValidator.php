<?php

declare(strict_types=1);

namespace Npt\Validator;

use Npt\Dto\SearchRequest;

/**
 * Валидатор для команды search
 */
final class SearchRequestValidator
{
    /**
     * @param array<string> $args
     */
    public function validate(array $args): SearchRequest
    {
        $query = null;
        $field = null;
        $since = null;
        $until = null;
        $pub = null;
        
        for ($i = 0; $i < count($args); $i++) {
            $arg = $args[$i];
            
            if ($arg === '--q') {
                if (!isset($args[$i + 1])) {
                    throw new \InvalidArgumentException('--q requires a value');
                }
                
                $query = $args[$i + 1];
                $i++;
            } elseif ($arg === '--field') {
                if (!isset($args[$i + 1])) {
                    throw new \InvalidArgumentException('--field requires a value');
                }
                
                $fieldArg = $args[$i + 1];
                $field = $this->parseFieldArg($fieldArg);
                $i++;
            } elseif ($arg === '--since') {
                if (!isset($args[$i + 1])) {
                    throw new \InvalidArgumentException('--since requires a value');
                }
                
                $since = filter_var($args[$i + 1], FILTER_VALIDATE_INT);
                if ($since === false) {
                    throw new \InvalidArgumentException('--since must be an integer timestamp');
                }
                
                $i++;
            } elseif ($arg === '--until') {
                if (!isset($args[$i + 1])) {
                    throw new \InvalidArgumentException('--until requires a value');
                }
                
                $until = filter_var($args[$i + 1], FILTER_VALIDATE_INT);
                if ($until === false) {
                    throw new \InvalidArgumentException('--until must be an integer timestamp');
                }
                
                $i++;
            } elseif ($arg === '--pub') {
                if (!isset($args[$i + 1])) {
                    throw new \InvalidArgumentException('--pub requires a value');
                }
                
                $pubHex = $args[$i + 1];
                $pub = hex2bin($pubHex);
                
                if ($pub === false || strlen($pub) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                    throw new \InvalidArgumentException('--pub must be a valid hex public key (64 hex chars)');
                }
                
                $i++;
            }
        }
        
        return new SearchRequest(
            query: $query,
            field: $field,
            since: $since,
            until: $until,
            pub: $pub
        );
    }

    /**
     * Парсит аргумент вида key=value
     * 
     * @return array<string, mixed>
     */
    private function parseFieldArg(string $arg): array
    {
        $parts = explode('=', $arg, 2);
        
        if (count($parts) !== 2) {
            throw new \InvalidArgumentException('--field format must be key=value');
        }
        
        [$key, $value] = $parts;
        
        // Пытаемся определить тип значения
        $typedValue = $this->parseValue($value);
        
        return [$key => $typedValue];
    }

    /**
     * Пытается определить тип значения
     */
    private function parseValue(string $value): mixed
    {
        // Проверяем int
        if (ctype_digit($value) || (str_starts_with($value, '-') && ctype_digit(substr($value, 1)))) {
            return (int) $value;
        }
        
        // Проверяем float
        if (is_numeric($value)) {
            return (float) $value;
        }
        
        // Проверяем bool
        if ($value === 'true') {
            return true;
        }
        
        if ($value === 'false') {
            return false;
        }
        
        // Проверяем null
        if ($value === 'null') {
            return null;
        }
        
        // Иначе строка
        return $value;
    }
}

