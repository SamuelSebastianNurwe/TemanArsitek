<?php

namespace App\Modules\Engagement\Database\Seeders;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Design;
use App\Modules\Engagement\Enums\ReviewStatus;
use App\Modules\Engagement\Models\Favorite;
use App\Modules\Engagement\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Favorit dan ulasan demo untuk akun AuthSeeder. Setiap baris dicari dulu lewat kunci uniknya,
 * sehingga seeder aman diulang dan data yang sudah diubah manual tidak ditimpa.
 */
class EngagementDemoSeeder extends Seeder
{
    private const HIDDEN_REASON = 'Memuat nomor telepon pribadi.';

    /**
     * email klien => judul desain yang difavoritkan
     *
     * @var array<string, list<string>>
     */
    private const DESIGN_FAVORITES = [
        'klien@temanarsitek.test' => ['Rumah Tropis Dua Lantai Dago', 'Rumah Kontemporer Cimahi'],
    ];

    /**
     * email klien => email arsitek yang difavoritkan
     *
     * @var array<string, list<string>>
     */
    private const ARCHITECT_FAVORITES = [
        'klien@temanarsitek.test' => ['arsitek@temanarsitek.test'],
        'klien1@temanarsitek.test' => ['arsitek@temanarsitek.test'],
    ];

    /**
     * [email klien, email arsitek, bintang, komentar, disembunyikan admin]
     *
     * @var list<array{0: string, 1: string, 2: int, 3: string, 4: bool}>
     */
    private const REVIEWS = [
        ['klien@temanarsitek.test', 'arsitek@temanarsitek.test', 5, 'Penjelasannya jelas dan sabar, saran tata letak dapurnya langsung bisa dipakai.', false],
        ['klien3@temanarsitek.test', 'arsitek@temanarsitek.test', 4, 'Responsif dan detail, hanya jadwalnya agak padat.', false],
        ['klien4@temanarsitek.test', 'arsitek1@temanarsitek.test', 2, 'Hubungi saya di 0812xxxx untuk desain lebih murah.', true],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $this->seedFavorites();
            $this->seedReviews();
        });
    }

    private function seedFavorites(): void
    {
        foreach (self::DESIGN_FAVORITES as $email => $titles) {
            foreach ($titles as $title) {
                $this->favorite($email, 'design_id', Design::where('title', $title)->value('id'));
            }
        }

        foreach (self::ARCHITECT_FAVORITES as $email => $architectEmails) {
            foreach ($architectEmails as $architectEmail) {
                $this->favorite($email, 'architect_id', $this->profileIdOf($architectEmail));
            }
        }
    }

    private function favorite(string $email, string $key, ?int $targetId): void
    {
        $userId = User::where('email', $email)->value('id');

        if ($userId === null || $targetId === null) {
            return;
        }

        if (Favorite::where('user_id', $userId)->where($key, $targetId)->exists()) {
            return;
        }

        (new Favorite)->forceFill(['user_id' => $userId, $key => $targetId])->save();
    }

    private function seedReviews(): void
    {
        $admin = User::where('email', config('teman_arsitek.admin.email'))->first();

        foreach (self::REVIEWS as [$clientEmail, $architectEmail, $rating, $comment, $hidden]) {
            $clientId = User::where('email', $clientEmail)->value('id');
            $architectId = $this->profileIdOf($architectEmail);

            if ($clientId === null || $architectId === null) {
                continue;
            }

            $review = Review::where('client_id', $clientId)->where('architect_id', $architectId)->first()
                ?? (new Review)->forceFill(['client_id' => $clientId, 'architect_id' => $architectId]);

            if ($review->exists) {
                continue;
            }

            $review->fill(['rating' => $rating, 'comment' => $comment]);
            $review->forceFill($hidden ? $this->hiddenAttributes($admin) : [])->save();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function hiddenAttributes(?User $admin): array
    {
        return [
            'status' => ReviewStatus::Hidden,
            'hidden_reason' => self::HIDDEN_REASON,
            'hidden_at' => now()->subDay(),
            'hidden_by' => $admin?->id,
        ];
    }

    private function profileIdOf(string $email): ?int
    {
        return ArchitectProfile::whereHas('user', fn ($query) => $query->where('email', $email))->value('id');
    }
}
