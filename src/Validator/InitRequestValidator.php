<?php

declare(strict_types=1);

namespace Npt\Validator;

use Npt\Dto\InitRequest;

/**
 * Валидатор для команды init
 */
final class InitRequestValidator
{
    /**
     * @param array<string> $args
     */
    public function validate(array $args): InitRequest
    {
        // init не требует аргументов
        return new InitRequest();
    }
}

