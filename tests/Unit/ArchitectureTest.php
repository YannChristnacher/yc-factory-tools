<?php

use Symfony\Component\Finder\Finder;

test('keeps Core independent from the other modules', function () {
    $root = dirname(__DIR__, 2);
    $files = Finder::create()->files()->name('*.php')->in("{$root}/app/Modules/Core")
        ->contains('/App\\\\Modules\\\\(?!Core\\\\)/');

    $offenders = array_map(
        fn (SplFileInfo $file) => substr($file->getPathname(), strlen($root) + 1),
        array_values(iterator_to_array($files)),
    );

    expect($offenders)->toBe([]);
});
