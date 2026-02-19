<?php

declare(strict_types=1);

namespace Npt\Validator;

use Npt\Dto\VerifyRequest;

/**
 * Валидатор для команды verify
 */
final class VerifyRequestValidator
{
    /**
     * @param array<string> $args
     */
    public function validate(array $args): VerifyRequest
    {
        // verify не требует аргументов
        return new VerifyRequest();
    }
}

