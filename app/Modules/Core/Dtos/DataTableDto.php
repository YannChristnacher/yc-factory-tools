<?php

namespace App\Modules\Core\Dtos;

use InvalidArgumentException;

/**
 * What the user can search, sort and filter: anything else in the URL is ignored.
 */
final readonly class DataTableDto
{
    /**
     * @param  list<string>  $searchable  Columns of the table.
     * @param  array<string, list<string>>  $sortable  Columns to sort on, by name in the URL.
     * @param  'asc'|'desc'  $defaultDirection
     * @param  array<string, DataTableFilterDto>  $filters  By name in the URL.
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        public array $searchable,
        public array $sortable,
        public string $defaultSort,
        public string $defaultDirection = 'asc',
        public array $filters = [],
    ) {
        if (! isset($sortable[$defaultSort])) {
            throw new InvalidArgumentException("The default sort [{$defaultSort}] is not sortable.");
        }
    }
}
