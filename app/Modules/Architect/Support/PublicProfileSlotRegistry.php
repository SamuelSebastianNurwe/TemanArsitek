<?php

namespace App\Modules\Architect\Support;

use App\Modules\Architect\Contracts\PublicProfileSlots;
use Closure;

class PublicProfileSlotRegistry implements PublicProfileSlots
{
    /** @var array<string, list<string>> */
    private array $views = [];

    /** @var list<string> */
    private array $eagerLoads = [];

    /** @var list<Closure> */
    private array $cardQueryExtensions = [];

    public function extendCardQuery(Closure $callback): void
    {
        $this->cardQueryExtensions[] = $callback;
    }

    public function cardQueryExtensions(): array
    {
        return $this->cardQueryExtensions;
    }

    public function register(string $slot, string $view): void
    {
        if (! in_array($view, $this->views[$slot] ?? [], true)) {
            $this->views[$slot][] = $view;
        }
    }

    public function eagerLoad(string $relation): void
    {
        if (! in_array($relation, $this->eagerLoads, true)) {
            $this->eagerLoads[] = $relation;
        }
    }

    public function eagerLoads(): array
    {
        return $this->eagerLoads;
    }

    public function viewsFor(string $slot): array
    {
        return $this->views[$slot] ?? [];
    }
}
