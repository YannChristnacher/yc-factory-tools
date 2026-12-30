<?php

use App\Modules\Auth\Models\User;
use App\Modules\Core\Dtos\DataTableDto;
use App\Modules\Core\Dtos\DataTableFilterDto;
use App\Modules\Core\Services\DataTableService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DataTableRowResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['email' => $this->email];
    }
}

/**
 * @param  array<string, mixed>  $query
 * @return array<string, mixed>
 */
function dataTable(array $query = []): array
{
    $definition = new DataTableDto(
        searchable: ['first_name', 'last_name', 'email'],
        sortable: ['name' => ['last_name', 'first_name'], 'email' => ['email'], 'id' => ['id']],
        defaultSort: 'id',
        defaultDirection: 'desc',
        filters: [
            'verified' => new DataTableFilterDto(
                label: 'Vérifié',
                options: [['value' => 'yes', 'label' => 'Oui'], ['value' => 'no', 'label' => 'Non']],
                apply: fn (Builder $builder, string $value) => $value === 'yes'
                    ? $builder->whereNotNull('email_verified_at')
                    : $builder->whereNull('email_verified_at'),
            ),
        ],
    );

    return app(DataTableService::class)->paginate(
        User::query(),
        $definition,
        Request::create('/', 'GET', $query),
        DataTableRowResource::class,
    );
}

/**
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function emails(array $query = []): array
{
    return array_column(dataTable($query)['rows'], 'email');
}

function person(string $firstName, string $lastName, string $email): void
{
    User::factory()->create(['first_name' => $firstName, 'last_name' => $lastName, 'email' => $email]);
}

beforeEach(function () {
    person('Marie', 'Curie', 'marie@example.com');
    person('Pierre', 'Curie', 'pierre@example.com');
    person('Ada', 'Lovelace', 'ada@test.org');
});

test('sends the rows, the state and what the table can do', function () {
    expect(dataTable())->toBe([
        'rows' => [['email' => 'ada@test.org'], ['email' => 'pierre@example.com'], ['email' => 'marie@example.com']],
        'state' => [
            'search' => '',
            'sort' => 'id',
            'direction' => 'desc',
            'page' => 1,
            'perPage' => 10,
            'filters' => ['verified' => null],
        ],
        'total' => 3,
        'sortable' => ['name', 'email', 'id'],
        'perPageOptions' => [10, 25, 50],
        'filters' => [[
            'name' => 'verified',
            'label' => 'Vérifié',
            'options' => [['value' => 'yes', 'label' => 'Oui'], ['value' => 'no', 'label' => 'Non']],
        ]],
    ]);
});

test('finds every word, in any column and any case', function (string $search, array $expected) {
    expect(emails(['search' => $search, 'sort' => 'email', 'direction' => 'asc']))->toBe($expected);
})->with([
    'first name' => ['PIERRE', ['pierre@example.com']],
    'last name' => ['curie', ['marie@example.com', 'pierre@example.com']],
    'full name' => ['marie curie', ['marie@example.com']],
    'start of the last name' => ['marie cu', ['marie@example.com']],
    'email' => ['test.org', ['ada@test.org']],
    'extra spaces' => ['  marie   curie ', ['marie@example.com']],
    'no result' => ['nobody', []],
]);

test('searches special characters as they are', function (string $character) {
    person('Odd', "Na{$character}me", 'odd@example.com');

    expect(emails(['search' => $character]))->toBe(['odd@example.com']);
})->with(['%', '_', '!', '\\', "'"]);

test('filters, alone and with a search', function () {
    User::query()->where('last_name', 'Curie')->update(['email_verified_at' => null]);

    expect(emails(['filters' => ['verified' => 'yes']]))->toBe(['ada@test.org'])
        ->and(emails(['filters' => ['verified' => 'no'], 'search' => 'marie']))->toBe(['marie@example.com'])
        ->and(dataTable(['filters' => ['verified' => 'no']])['state']['filters'])->toBe(['verified' => 'no']);
});

test('sorts on every column of the key, in both directions', function () {
    $ascending = ['marie@example.com', 'pierre@example.com', 'ada@test.org'];

    expect(emails(['sort' => 'name', 'direction' => 'asc']))->toBe($ascending)
        ->and(emails(['sort' => 'name', 'direction' => 'desc']))->toBe(array_reverse($ascending));
});

test('never repeats a row when the sorted values are equal', function () {
    User::factory()->count(27)->create(['first_name' => 'Same', 'last_name' => 'Name']);

    $all = array_merge(...array_map(fn (string $page) => emails(['sort' => 'name', 'page' => $page]), ['1', '2', '3']));

    expect($all)->toHaveCount(30)->and(array_unique($all))->toHaveCount(30);
});

test('changes the size and the page', function () {
    User::factory()->count(27)->create();

    expect(emails(['per_page' => '25']))->toHaveCount(25)
        ->and(emails(['per_page' => '25', 'page' => '2']))->toHaveCount(5)
        ->and(dataTable(['page' => '2'])['state']['page'])->toBe(2);
});

test('shows the last page beyond the end', function () {
    User::factory()->count(9)->create();

    $table = dataTable(['page' => '99']);

    expect($table['state']['page'])->toBe(2)
        ->and($table['rows'])->toHaveCount(2)
        ->and(dataTable(['page' => '99', 'search' => 'nobody'])['state']['page'])->toBe(1);
});

test('uses the default values instead of unknown ones', function (array $query) {
    expect(dataTable($query))->toBe(dataTable());
})->with([
    'sort' => [['sort' => 'password']],
    'direction' => [['direction' => 'sideways']],
    'size' => [['per_page' => '1000']],
    'page' => [['page' => '-1']],
    'text as page' => [['page' => 'abc']],
    'filter value' => [['filters' => ['verified' => 'maybe']]],
    'filter name' => [['filters' => ['password' => 'x']]],
    'text as filters' => [['filters' => 'x']],
    'lists' => [['search' => ['x'], 'sort' => ['x'], 'direction' => ['x'], 'page' => ['x'], 'per_page' => ['x'], 'filters' => ['verified' => ['x']]]],
]);

test('refuses a default sort that does not exist', function () {
    new DataTableDto(searchable: [], sortable: ['id' => ['id']], defaultSort: 'name');
})->throws(InvalidArgumentException::class);
