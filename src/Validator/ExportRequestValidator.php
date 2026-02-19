<?php

declare(strict_types=1);

namespace Npt\Validator;

use Npt\Dto\ExportRequest;

/**
 * Валидатор для команды export
 */
final class ExportRequestValidator
{
    /**
     * @param array<string> $args
     */
    public function validate(array $args): ExportRequest
    {
        // export не требует аргументов
        return new ExportRequest();
    }
}

