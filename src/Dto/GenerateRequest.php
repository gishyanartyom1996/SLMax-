<?php

declare(strict_types=1);

namespace Npt\Dto;

/**
 * Immutable DTO для команды generate
 */
final readonly class GenerateRequest
{
    public function __construct(
        public int $count,
        public bool $random,
        public ?string $templatePath
    ) {
    }
}

