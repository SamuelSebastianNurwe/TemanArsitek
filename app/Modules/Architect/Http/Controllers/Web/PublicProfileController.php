<?php

namespace App\Modules\Architect\Http\Controllers\Web;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\PublicArchitectService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicProfileController extends Controller
{
    public function __construct(private readonly PublicArchitectService $architects) {}

    public function index(): View
    {
        return view('architect::public.index', ['profiles' => $this->architects->paginate()]);
    }

    public function show(int $id): View
    {
        return $this->renderProfile($this->architects->findVisible($id), false);
    }

    public function preview(Request $request): View
    {
        $profile = $request->user()->architectProfile()->firstOrFail();

        return $this->renderProfile($this->architects->loadForDisplay($profile), true);
    }

    private function renderProfile(ArchitectProfile $profile, bool $isPreview): View
    {
        return view('architect::public.show', [
            'profile' => $profile,
            'isPreview' => $isPreview,
            'buildingTypes' => $this->architects->buildingTypes($profile),
        ]);
    }
}
