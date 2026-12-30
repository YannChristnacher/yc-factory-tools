<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Dtos\DataTableDto;
use App\Modules\Core\Dtos\DataTableFilterDto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * Applies the search, filters, sort and page of the URL to a query.
 * The result mirrors the DataTable interface in resources/js/modules/core/Types/dataTable.type.ts.
 *
 * @phpstan-type State array{search: string, sort: string, direction: string, page: int, perPage: int, filters: array<string, string|null>}
 */
class DataTableService
{
    /** The first one is the default. */
    private const array PER_PAGE = [10, 25, 50];

    private const int MAX_SEARCH_LENGTH = 255;

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  class-string<JsonResource>  $resource
     * @return array{rows: array<mixed>, state: State, total: int, sortable: list<string>, perPageOptions: list<int>, filters: list<array{name: string, label: string, options: list<array{value: string, label: string}>}>}
     */
    public function paginate(Builder $query, DataTableDto $table, Request $request, string $resource): array
    {
        $state = $this->state($table, $request);

        $this->search($query, $table->searchable, $state['search']);
        $this->filter($query, $table, $state['filters']);

        $total = $query->count();
        // The last rows of the last page may have been deleted.
        $state['page'] = min($state['page'], max(1, (int) ceil($total / $state['perPage'])));

        $this->sort($query, $table->sortable[$state['sort']], $state['direction']);
        $rows = $query->forPage($state['page'], $state['perPage'])->get();

        return [
            'rows' => $resource::collection($rows)->resolve($request),
            'state' => $state,
            'total' => $total,
            'sortable' => array_keys($table->sortable),
            'perPageOptions' => self::PER_PAGE,
            'filters' => $this->describeFilters($table),
        ];
    }

    /**
     * @return State
     */
    private function state(DataTableDto $table, Request $request): array
    {
        $sort = $this->text($request->query('sort'));
        $direction = $this->text($request->query('direction'));
        $perPage = (int) $this->text($request->query('per_page'));

        return [
            'search' => Str::substr(Str::squish($this->text($request->query('search'))), 0, self::MAX_SEARCH_LENGTH),
            'sort' => isset($table->sortable[$sort]) ? $sort : $table->defaultSort,
            'direction' => in_array($direction, ['asc', 'desc'], true) ? $direction : $table->defaultDirection,
            'page' => max(1, (int) $this->text($request->query('page'))),
            'perPage' => in_array($perPage, self::PER_PAGE, true) ? $perPage : self::PER_PAGE[0],
            'filters' => $this->filterValues($table, $request->query('filters')),
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function filterValues(DataTableDto $table, mixed $values): array
    {
        $selected = [];

        foreach ($table->filters as $name => $filter) {
            $value = $this->text(is_array($values) ? ($values[$name] ?? null) : null);
            $selected[$name] = in_array($value, array_column($filter->options, 'value'), true) ? $value : null;
        }

        return $selected;
    }

    /**
     * The URL can contain a list where a text is expected.
     */
    private function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    /**
     * Each word must be in one of the columns, so that a full name is found without joining columns.
     *
     * @param  Builder<covariant Model>  $query
     * @param  list<string>  $columns
     */
    private function search(Builder $query, array $columns, string $search): void
    {
        if ($search === '' || $columns === []) {
            return;
        }

        foreach (explode(' ', $search) as $word) {
            // Databases do not share the same default escape character.
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';

            $query->where(function (Builder $condition) use ($columns, $pattern): void {
                foreach ($columns as $column) {
                    $wrapped = $condition->getGrammar()->wrap($condition->qualifyColumn($column));
                    // @phpstan-ignore argument.type (column names are written in the code, never read from the URL)
                    $condition->orWhereRaw("{$wrapped} like ? escape '!'", [$pattern]);
                }
            });
        }
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  array<string, string|null>  $values
     */
    private function filter(Builder $query, DataTableDto $table, array $values): void
    {
        foreach ($values as $name => $value) {
            if ($value !== null) {
                ($table->filters[$name]->apply)($query, $value);
            }
        }
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  list<string>  $columns
     */
    private function sort(Builder $query, array $columns, string $direction): void
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        // Without the key, rows with equal values could appear on two pages.
        foreach ([...$columns, $query->getModel()->getKeyName()] as $column) {
            $query->orderBy($query->qualifyColumn($column), $direction);
        }
    }

    /**
     * @return list<array{name: string, label: string, options: list<array{value: string, label: string}>}>
     */
    private function describeFilters(DataTableDto $table): array
    {
        return array_map(
            fn (string $name, DataTableFilterDto $filter): array => [
                'name' => $name,
                'label' => $filter->label,
                'options' => $filter->options,
            ],
            array_keys($table->filters),
            $table->filters,
        );
    }
}
