<?php

namespace Tests\Feature\Engagement;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Engagement\Enums\ReviewStatus;
use App\Modules\Engagement\Models\Review;
use App\Modules\Engagement\Services\ReviewModerationService;
use App\Modules\Engagement\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/engagement/admin/reviews';

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function asApi(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    public function test_hide_removes_review_from_profile_and_average(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create();
        $keep = Review::factory()->forArchitect($architect)->rated(5)->create();
        $bad = Review::factory()->forArchitect($architect)->rated(1)->create(['comment' => 'Komentar kasar sekali dan menyinggung.']);
        $admin = $this->admin();

        $this->get(route('architect.public.show', $architect->id))->assertSee('Komentar kasar sekali dan menyinggung.');

        $this->actingAs($admin)
            ->post(route('engagement.admin.reviews.hide', $bad->id), ['reason' => 'Mengandung kata kasar.'])
            ->assertRedirect(route('engagement.admin.reviews.index'))
            ->assertSessionHas('status', 'Ulasan disembunyikan dari publik.');

        $bad->refresh();
        $this->assertSame(ReviewStatus::Hidden, $bad->status);
        $this->assertSame('Mengandung kata kasar.', $bad->hidden_reason);
        $this->assertSame($admin->id, $bad->hidden_by);
        $this->assertNotNull($bad->hidden_at);

        auth()->logout();
        $this->get(route('architect.public.show', $architect->id))->assertDontSee('Komentar kasar sekali dan menyinggung.');
        $summary = app(ReviewService::class)->summaryFor($architect);
        $this->assertSame(1, $summary->count);
        $this->assertSame(5.0, (float) $summary->average);
        $this->assertSame(ReviewStatus::Published, $keep->refresh()->status);
    }

    public function test_author_sees_hidden_reason_on_edit_form(): void
    {
        $review = Review::factory()->create();
        $this->actingAs($this->admin())
            ->post(route('engagement.admin.reviews.hide', $review->id), ['reason' => 'Berisi promosi.']);

        $this->actingAs($review->client)
            ->get(route('engagement.reviews.edit', $review->architect_id))
            ->assertOk()
            ->assertSee('Ulasan Anda disembunyikan admin: Berisi promosi.');
    }

    public function test_hide_requires_reason_and_reopens_modal(): void
    {
        $review = Review::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from(route('engagement.admin.reviews.index'))
            ->post(route('engagement.admin.reviews.hide', $review->id), ['reason' => '', 'review_id' => $review->id])
            ->assertRedirect(route('engagement.admin.reviews.index'))
            ->assertSessionHasErrors(['reason' => 'Alasan wajib diisi.']);

        $this->assertSame(ReviewStatus::Published, $review->refresh()->status);

        $this->actingAs($admin)
            ->from(route('engagement.admin.reviews.index'))
            ->post(route('engagement.admin.reviews.hide', $review->id), ['reason' => str_repeat('a', 1001), 'review_id' => $review->id])
            ->assertSessionHasErrors('reason');

        $page = $this->actingAs($admin)->followingRedirects()
            ->from(route('engagement.admin.reviews.index'))
            ->post(route('engagement.admin.reviews.hide', $review->id), ['reason' => '', 'review_id' => $review->id]);
        $page->assertSee('data-open-on-load', false)->assertSee('Alasan wajib diisi.');
    }

    public function test_double_hide_or_restore_published_fails_with_status_error(): void
    {
        $service = app(ReviewModerationService::class);
        $admin = $this->admin();
        $review = Review::factory()->create();

        try {
            $service->restore($review);
            $this->fail('Pemulihan ulasan tampil harus gagal.');
        } catch (ValidationException $e) {
            $this->assertSame('Hanya ulasan yang disembunyikan yang bisa dipulihkan.', $e->errors()['status'][0]);
        }

        $service->hide($review, $admin, 'Spam.');

        try {
            $service->hide($review->fresh(), $admin, 'Spam lagi.');
            $this->fail('Sembunyikan ganda harus gagal.');
        } catch (ValidationException $e) {
            $this->assertSame('Hanya ulasan yang tampil yang bisa disembunyikan.', $e->errors()['status'][0]);
        }

        $this->actingAs($admin)
            ->from(route('engagement.admin.reviews.index'))
            ->post(route('engagement.admin.reviews.hide', $review->id), ['reason' => 'Lagi'])
            ->assertSessionHasErrors('status');
    }

    public function test_restore(): void
    {
        $review = Review::factory()->hidden()->create();
        $review->forceFill(['hidden_by' => $this->admin()->id])->save();

        $this->actingAs($this->admin())
            ->post(route('engagement.admin.reviews.restore', $review->id))
            ->assertRedirect(route('engagement.admin.reviews.index'))
            ->assertSessionHas('status', 'Ulasan dipulihkan.');

        $review->refresh();
        $this->assertSame(ReviewStatus::Published, $review->status);
        $this->assertNull($review->hidden_reason);
        $this->assertNull($review->hidden_at);
        $this->assertNull($review->hidden_by);
    }

    public function test_index_tabs_search_and_rating_filter(): void
    {
        $admin = $this->admin();
        $architect = ArchitectProfile::factory()->verified()->create();
        $shown = Review::factory()->forArchitect($architect)->rated(5)->create(['comment' => 'Ulasan tampil mantap sekali.']);
        Review::factory()->hidden('Spam promosi.')->rated(2)->create(['comment' => 'Ulasan tersembunyi rahasia.']);
        $other = Review::factory()->rated(3)->create(['comment' => 'Ulasan lain biasa saja.']);

        $this->actingAs($admin)->get(route('engagement.admin.reviews.index'))
            ->assertOk()
            ->assertSee('Moderasi Ulasan')
            ->assertSee('Ulasan tampil mantap sekali.')
            ->assertSee($shown->client->name)
            ->assertSee(route('admin.architects.show', $architect->id), false)
            ->assertDontSee('Ulasan tersembunyi rahasia.');

        $this->actingAs($admin)->get(route('engagement.admin.reviews.index', ['status' => 'hidden']))
            ->assertSee('Ulasan tersembunyi rahasia.')
            ->assertSee('Spam promosi.')
            ->assertDontSee('Ulasan tampil mantap sekali.');

        $this->actingAs($admin)->get(route('engagement.admin.reviews.index', ['status' => 'all']))
            ->assertSee('Ulasan tersembunyi rahasia.')
            ->assertSee('Ulasan tampil mantap sekali.');

        $this->actingAs($admin)->get(route('engagement.admin.reviews.index', ['status' => 'all', 'search' => $other->client->name]))
            ->assertSee('Ulasan lain biasa saja.')
            ->assertDontSee('Ulasan tampil mantap sekali.');

        $this->actingAs($admin)->get(route('engagement.admin.reviews.index', ['status' => 'all', 'search' => $architect->user->name]))
            ->assertSee('Ulasan tampil mantap sekali.')
            ->assertDontSee('Ulasan lain biasa saja.');

        $this->actingAs($admin)->get(route('engagement.admin.reviews.index', ['status' => 'all', 'rating' => 3]))
            ->assertSee('Ulasan lain biasa saja.')
            ->assertDontSee('Ulasan tampil mantap sekali.');

        $this->actingAs($admin)->get(route('engagement.admin.reviews.index', ['status' => 'bogus', 'rating' => 9]))
            ->assertRedirect(route('engagement.admin.reviews.index'));

        $this->assertSame(
            ['published' => 2, 'hidden' => 1, 'all' => 3],
            app(ReviewModerationService::class)->countByStatus(),
        );
    }

    public function test_guest_redirected_and_non_admin_403(): void
    {
        $review = Review::factory()->create();

        $this->get(route('engagement.admin.reviews.index'))->assertRedirect(route('login'));
        $this->post(route('engagement.admin.reviews.hide', $review->id), ['reason' => 'x'])->assertRedirect(route('login'));

        foreach ([User::factory()->client()->create(), User::factory()->architect()->create()] as $user) {
            $this->actingAs($user)->get(route('engagement.admin.reviews.index'))->assertForbidden();
            $this->actingAs($user)->post(route('engagement.admin.reviews.hide', $review->id), ['reason' => 'x'])->assertForbidden();
            $this->actingAs($user)->post(route('engagement.admin.reviews.restore', $review->id))->assertForbidden();
        }

        $this->assertSame(ReviewStatus::Published, $review->refresh()->status);
        $this->actingAs($this->admin())->post(route('engagement.admin.reviews.hide', 999999999), ['reason' => 'x'])->assertNotFound();
    }

    public function test_api_hide_restore_422_401_403(): void
    {
        $review = Review::factory()->create();
        $admin = $this->admin();

        $this->getJson(self::API)->assertUnauthorized();
        $this->postJson(self::API."/{$review->id}/hide", ['reason' => 'x'])->assertUnauthorized();
        $this->asApi(User::factory()->client()->create())->getJson(self::API)->assertForbidden();
        $this->asApi(User::factory()->architect()->create())->postJson(self::API."/{$review->id}/hide", ['reason' => 'x'])->assertForbidden();

        $this->asApi($admin)->postJson(self::API."/{$review->id}/hide", ['reason' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');

        $this->asApi($admin)->postJson(self::API."/{$review->id}/restore")
            ->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->asApi($admin)->postJson(self::API."/{$review->id}/hide", ['reason' => 'Spam.'])
            ->assertOk()
            ->assertJsonPath('message', 'Ulasan disembunyikan.')
            ->assertJsonPath('data.status', 'hidden')
            ->assertJsonPath('data.hidden_reason', 'Spam.')
            ->assertJsonPath('data.client.id', $review->client_id);

        $this->asApi($admin)->postJson(self::API."/{$review->id}/hide", ['reason' => 'Spam.'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->asApi($admin)->getJson(self::API.'?status=hidden')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $review->id)
            ->assertJsonPath('data.0.client.name', $review->client->name);

        $this->asApi($admin)->getJson(self::API.'?status=bogus')->assertUnprocessable();

        $this->asApi($admin)->postJson(self::API."/{$review->id}/restore")
            ->assertOk()
            ->assertJsonPath('message', 'Ulasan dipulihkan.')
            ->assertJsonPath('data.status', 'published');
    }

    public function test_sidebar_marks_review_moderation_active(): void
    {
        $this->actingAs($this->admin())
            ->get(route('engagement.admin.reviews.index'))
            ->assertSee('href="'.route('engagement.admin.reviews.index').'" class="admin-nav__link is-active" aria-current="page"', false);
    }
}
