<?php

use App\Modules\Core\Dtos\MenuItem;

test('refuses an invalid item', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'blank title' => [
        fn () => new MenuItem(title: ' ', route: 'home'),
        'The title of a menu item cannot be blank.',
    ],
    'neither route nor children' => [
        fn () => new MenuItem(title: 'Item'),
        'The menu item [Item] needs a route or children.',
    ],
    'more than two levels' => [
        fn () => new MenuItem(title: 'Item', children: [
            new MenuItem(title: 'Child', children: [
                new MenuItem(title: 'Grandchild', route: 'home'),
            ]),
        ]),
        'The menu item [Item] has more than two levels.',
    ],
]);

test('is visible by default', function () {
    expect(new MenuItem(title: 'Item', route: 'home')->visible)->toBeTrue();
});
