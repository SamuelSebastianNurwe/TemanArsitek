<?php

namespace App\Modules\Engagement\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Engagement\Models\Review;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class ReviewService
{
    public function __construct(private readonly ReviewEligibility $eligibility) {}

    /**
     * @throws ModelNotFoundException bila arsitek tidak publik
     */
    public function findVisibleArchitect(int $id): ArchitectProfile
    {
        $architect = ArchitectProfile::query()->with('user')->findOrFail($id);

        if (! $architect->isPubliclyVisible()) {
            throw (new ModelNotFoundException)->setModel(ArchitectProfile::class, [$id]);
        }

        return $architect;
    }

    public function findFor(User $client, ArchitectProfile $architect): ?Review
    {
        return Review::query()->where('client_id', $client->id)->where('architect_id', $architect->id)->first();
    }

    /**
     * Membuat atau mengubah ulasan; status moderasi tidak disentuh (P-14).
     *
     * @throws AuthorizationException bila klien belum layak mengulas
     */
    public function save(User $client, ArchitectProfile $architect, int $rating, string $comment): Review
    {
        if (! $this->eligibility->canWrite($client, $architect)) {
            throw new AuthorizationException($this->eligibility->denyMessage());
        }

        return DB::transaction(function () use ($client, $architect, $rating, $comment) {
            $review = Review::query()
                ->where('client_id', $client->id)
                ->where('architect_id', $architect->id)
                ->lockForUpdate()
                ->first() ?? (new Review)->forceFill(['client_id' => $client->id, 'architect_id' => $architect->id]);

            $review->fill(['rating' => $rating, 'comment' => $comment])->save();

            return $review;
        });
    }
}
