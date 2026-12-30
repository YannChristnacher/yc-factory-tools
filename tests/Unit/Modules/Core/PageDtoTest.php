<?php

use App\Modules\Core\Dtos\PageDto;

test('has no subtitle and no props by default', function () {
    $page = new PageDto(component: 'any/Page', title: 'Titre');

    expect($page->meta())->toBe(['title' => 'Titre', 'subtitle' => null])
        ->and($page->props)->toBe([]);
});

test('refuses a blank title', function (string $title) {
    expect(fn () => new PageDto(component: 'any/Page', title: $title))
        ->toThrow(InvalidArgumentException::class, 'title');
})->with(['empty' => '', 'spaces' => '   ']);

test('refuses the reserved "page" prop', function () {
    expect(fn () => new PageDto(component: 'any/Page', title: 'Titre', props: ['page' => 2]))
        ->toThrow(InvalidArgumentException::class, '"page"');
});

test('accepts a prop named "title"', function () {
    $page = new PageDto(component: 'any/Page', title: 'Titre', props: ['title' => 'Article']);

    expect($page->props)->toBe(['title' => 'Article'])
        ->and($page->meta()['title'])->toBe('Titre');
});
