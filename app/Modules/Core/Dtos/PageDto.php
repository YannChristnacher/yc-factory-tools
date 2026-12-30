<?php

namespace App\Modules\Core\Dtos;

use InvalidArgumentException;

/**
 * Build it with named arguments: required parameters may be added over time.
 */
final readonly class PageDto
{
    /**
     * @param  array<string, mixed>  $props
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        public string $component,
        public string $title,
        public ?string $subtitle = null,
        public array $props = [],
    ) {
        if (trim($title) === '') {
            throw new InvalidArgumentException("The title of the page [{$component}] cannot be blank.");
        }

        if (array_key_exists('page', $props)) {
            throw new InvalidArgumentException("The prop \"page\" of the page [{$component}] is reserved for its metadata.");
        }
    }

    /**
     * PageController adds the breadcrumbs to it. Together they mirror the PageMeta interface
     * in resources/js/modules/core/Types/page.type.ts.
     *
     * @return array{title: string, subtitle: string|null}
     */
    public function meta(): array
    {
        return ['title' => $this->title, 'subtitle' => $this->subtitle];
    }
}
