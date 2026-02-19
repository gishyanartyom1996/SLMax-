<?php

declare(strict_types=1);

namespace Npt\Dto;

/**
 * Immutable DTO для команды write
 */
final readonly class WriteRequest
{
    public function __construct(
        public bool $stdin
    ) {
    }
}

