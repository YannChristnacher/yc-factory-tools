<?php

namespace App\Modules\Core\Services;

use Inertia\Inertia;

/**
 * Shows a message above the content of the next page, even after a redirect.
 * Mirrors the Alert interface in resources/js/modules/core/Types/alert.type.ts.
 */
class AlertService
{
    public function success(string $text): void
    {
        $this->send('success', $text);
    }

    public function error(string $text): void
    {
        $this->send('error', $text);
    }

    private function send(string $color, string $text): void
    {
        Inertia::flash('alert', ['color' => $color, 'text' => $text]);
    }
}
