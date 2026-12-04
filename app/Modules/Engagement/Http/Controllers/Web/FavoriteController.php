<?php

namespace App\Modules\Engagement\Http\Controllers\Web;

use App\Modules\Engagement\Enums\FavoriteType;
use App\Modules\Engagement\Http\Requests\FavoriteIndexRequest;
use App\Modules\Engagement\Services\FavoriteService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function __construct(private readonly FavoriteService $favorites) {}

    public function index(FavoriteIndexRequest $request): View
    {
        $type = $request->type();
        $client = $request->user();

        return view('engagement::favorites.index', [
            'type' => $type,
            'types' => FavoriteType::cases(),
            'counts' => $this->favorites->counts($client),
            'items' => $type === FavoriteType::Designs
                ? $this->favorites->paginateDesigns($client)
                : $this->favorites->paginateArchitects($client),
        ]);
    }

    public function storeDesign(Request $request, int $design): RedirectResponse
    {
        $this->favorites->addDesign($request->user(), $this->favorites->findDesign($design));

        return back()->with('status', 'Disimpan ke favorit.');
    }

    public function destroyDesign(Request $request, int $design): RedirectResponse
    {
        $this->favorites->removeDesign($request->user(), $this->favorites->findDesign($design));

        return back()->with('status', 'Dihapus dari favorit.');
    }

    public function storeArchitect(Request $request, int $architectProfile): RedirectResponse
    {
        $this->favorites->addArchitect($request->user(), $this->favorites->findArchitect($architectProfile));

        return back()->with('status', 'Disimpan ke favorit.');
    }

    public function destroyArchitect(Request $request, int $architectProfile): RedirectResponse
    {
        $this->favorites->removeArchitect($request->user(), $this->favorites->findArchitect($architectProfile));

        return back()->with('status', 'Dihapus dari favorit.');
    }
}
