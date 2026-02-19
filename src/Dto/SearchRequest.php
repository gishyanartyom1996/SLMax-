<?php

declare(strict_types=1);

namespace Npt\Dto;

/**
 * Immutable DTO для команды search
 */
final readonly class SearchRequest
{
    /**
     * @param string|null $query Текстовый поиск
     * @param array<string, mixed>|null $field Поиск по полям
     * @param int|null $since Временной фильтр (от)
     * @param int|null $until Временной фильтр (до)
     * @param string|null $pub Фильтр по публичному ключу (binary)
     */
    public function __construct(
        public ?string $query,
        public ?array $field,
        public ?int $since,
        public ?int $until,
        public ?string $pub
    ) {
    }

    /**
     * Преобразует в массив критериев для SearchEngine
     */
    public function toCriteria(): array
    {
        $criteria = [];
        
        if ($this->query !== null) {
            $criteria['query'] = $this->query;
        }
        
        if ($this->field !== null) {
            $criteria['field'] = $this->field;
        }
        
        if ($this->since !== null) {
            $criteria['since'] = $this->since;
        }
        
        if ($this->until !== null) {
            $criteria['until'] = $this->until;
        }
        
        if ($this->pub !== null) {
            $criteria['pub'] = $this->pub;
        }
        
        return $criteria;
    }
}

