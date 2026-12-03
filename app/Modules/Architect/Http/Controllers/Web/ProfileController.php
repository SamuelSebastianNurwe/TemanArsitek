<?php

namespace App\Modules\Architect\Http\Controllers\Web;

use App\Modules\Architect\Http\Requests\UpdateArchitectProfileRequest;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\ArchitectProfileService;
use App\Modules\Catalog\Contracts\CatalogFilterOptions;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /** Tombol "Ajukan Verifikasi" mengirim form yang sama dengan intent=submit: simpan, lalu ajukan. */
    private const SUBMIT_INTENT = 'submit';

    private const SAVED_NOT_SUBMITTED_MESSAGE = 'Perubahan disimpan, tetapi profil belum bisa diajukan. Lengkapi kolom yang ditandai.';

    public function __construct(
        private readonly ArchitectProfileService $profileService,
        private readonly CatalogFilterOptions $filterOptions,
    ) {}

    public function edit(Request $request): View
    {
        $profile = $this->ownProfile($request);

        return view('architect::profile', [
            'profile' => $profile,
            'missingFields' => $this->profileService->missingRequiredFields($profile),
            'locationsByProvince' => $this->filterOptions->locationsByProvince(),
        ]);
    }

    public function update(UpdateArchitectProfileRequest $request): RedirectResponse
    {
        $profile = $this->ownProfile($request);
        Gate::authorize('update', $profile);

        $wasVerified = ! $profile->verification_status->canBeSubmitted();
        $profile = $this->profileService->update($profile, $request->profileData(), $request->file('photo'));

        if ($request->input('intent') === self::SUBMIT_INTENT && $profile->verification_status->canBeSubmitted()) {
            return $this->submitAfterSave($request, $profile);
        }

        $message = $wasVerified
            ? 'Profil disimpan dan dikirim untuk ditinjau ulang.'
            : 'Profil berhasil disimpan.';

        return redirect()->route('architect.profile.edit')->with('status', $message);
    }

    public function submit(Request $request): RedirectResponse
    {
        return $this->submitAndRedirect($request, $this->ownProfile($request));
    }

    private function submitAfterSave(Request $request, ArchitectProfile $profile): RedirectResponse
    {
        try {
            return $this->submitAndRedirect($request, $profile);
        } catch (ValidationException $exception) {
            session()->flash('status', self::SAVED_NOT_SUBMITTED_MESSAGE);

            throw $exception->redirectTo(route('architect.profile.edit'));
        }
    }

    private function submitAndRedirect(Request $request, ArchitectProfile $profile): RedirectResponse
    {
        Gate::authorize('submit', $profile);

        $this->profileService->submit($profile);

        return redirect()->route('architect.profile.edit')
            ->with('status', 'Profil berhasil diajukan. Admin akan meninjaunya.');
    }

    private function ownProfile(Request $request): ArchitectProfile
    {
        return $request->user()->architectProfile()->with(['user', 'location', 'latestRejection'])->firstOrFail();
    }
}
