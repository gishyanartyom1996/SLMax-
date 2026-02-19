<?php

declare(strict_types=1);

namespace Npt\Dto;

/**
 * Immutable DTO для команды read
 */
final readonly class ReadRequest
{
    public function __construct(
        public int $from,
        public ?int $limit,
        public bool $hex
    ) {
    }
}

