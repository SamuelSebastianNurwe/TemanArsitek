<?php

namespace App\Modules\Architect\Support;

use App\Modules\Architect\Contracts\PublicProfileSlots;

class PublicProfileSlotRegistry implements PublicProfileSlots
{
    /** @var array<string, list<string>> */
    private array $views = [];

    public function register(string $slot, string $view): void
    {
        if (! in_array($view, $this->views[$slot] ?? [], true)) {
            $this->views[$slot][] = $view;
        }
    }

    public function viewsFor(string $slot): array
    {
        return $this->views[$slot] ?? [];
    }
}
