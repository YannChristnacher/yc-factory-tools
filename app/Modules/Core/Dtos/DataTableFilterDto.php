<?php

namespace App\Modules\Core\Dtos;

use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * A choice in a list. Any value outside the options is ignored.
 */
final readonly class DataTableFilterDto
{
    /**
     * @param  list<array{value: string, label: string}>  $options
     * @param  Closure(Builder<*>, string): mixed  $apply  Adds the condition to the query.
     */
    public function __construct(
        public string $label,
        public array $options,
        public Closure $apply,
    ) {}
}
