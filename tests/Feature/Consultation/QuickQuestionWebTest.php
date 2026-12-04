<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickQuestionWebTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/tanya-singkat';

    private const QUESTION = 'Berapa kira-kira biaya desain rumah 100 meter persegi?';

    public function test_form_shows_quota_and_automated_notice(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get(self::URL)
            ->assertOk()
            ->assertSee('Tanya Singkat')
            ->assertSee('Sisa kuota: 5 dari 5 pertanyaan (30 hari terakhir).')
            ->assertSee('dijawab otomatis oleh sistem')
            ->assertSee('Kirim Pertanyaan');
    }

    public function test_form_shows_visible_architect_card(): void
    {
        $client = User::factory()->client()->create();
        $profile = ArchitectProfile::factory()->verified()->create();
        $profile->user->update(['name' => 'Budi Santoso']);

        $this->actingAs($client)->get(self::URL.'?arsitek='.$profile->id)
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('name="architect_id" value="'.$profile->id.'"', false);
    }

    public function test_form_with_unknown_or_hidden_architect_is_404(): void
    {
        $client = User::factory()->client()->create();
        $pending = ArchitectProfile::factory()->pending()->create();

        $this->actingAs($client)->get(self::URL.'?arsitek='.$pending->id)->assertNotFound();
        $this->actingAs($client)->get(self::URL.'?arsitek=999999')->assertNotFound();
        $this->actingAs($client)->get(self::URL.'?arsitek=abc')->assertNotFound();
        $this->actingAs($client)->get(self::URL.'?arsitek=99999999999999999999')->assertNotFound();
    }

    public function test_zero_quick_limit_does_not_crash_form_or_store(): void
    {
        config(['teman_arsitek.consultation.quick_limit' => 0]);
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get(self::URL)
            ->assertOk()
            ->assertSee('Kuota belum tersedia.');

        $this->actingAs($client)->from(self::URL)->post(self::URL, ['topic' => 'cost', 'question' => self::QUESTION])
            ->assertSessionHasErrors('question');
        $this->assertSame(0, Consultation::query()->quick()->forClient($client)->count());
    }

    public function test_store_redirects_with_flash(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->post(self::URL, ['topic' => 'cost', 'question' => self::QUESTION])
            ->assertRedirect(route('consultation.show', Consultation::query()->quick()->forClient($client)->firstOrFail()))
            ->assertSessionHas('status', 'Pertanyaan terjawab. Lihat jawaban otomatis di bawah.');

        $this->assertSame(1, Consultation::query()->quick()->forClient($client)->count());
    }

    public function test_store_with_architect_redirects_to_conversation(): void
    {
        $client = User::factory()->client()->create();
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($client)->post(self::URL, ['topic' => 'cost', 'question' => self::QUESTION, 'architect_id' => $profile->id])
            ->assertRedirect(route('consultation.show', Consultation::query()->quick()->firstOrFail()));

        $this->assertSame($profile->id, Consultation::query()->quick()->first()->architect_id);
    }

    public function test_store_with_hidden_architect_shows_error(): void
    {
        $client = User::factory()->client()->create();
        $pending = ArchitectProfile::factory()->pending()->create();

        $this->actingAs($client)->post(self::URL, ['topic' => 'cost', 'question' => self::QUESTION, 'architect_id' => $pending->id])
            ->assertSessionHasErrors(['architect_id' => 'Arsitek tidak ditemukan.']);

        $this->assertSame(0, Consultation::query()->count());
    }

    public function test_validation_errors_do_not_use_quota(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->post(self::URL, ['question' => self::QUESTION])
            ->assertSessionHasErrors(['topic' => 'Pilih topik pertanyaan.']);
        $this->actingAs($client)->post(self::URL, ['topic' => 'cost', 'question' => 'pendek'])
            ->assertSessionHasErrors(['question' => 'Pertanyaan minimal 10 karakter.']);
        $this->actingAs($client)->post(self::URL, ['topic' => 'cost', 'question' => str_repeat('a', 2001)])
            ->assertSessionHasErrors(['question' => 'Pertanyaan maksimal 2000 karakter.']);

        $this->actingAs($client)->get(self::URL)->assertSee('Sisa kuota: 5 dari 5');
        $this->assertSame(0, Consultation::query()->count());
    }

    public function test_question_of_only_spaces_is_rejected(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->post(self::URL, ['topic' => 'cost', 'question' => str_repeat(' ', 20)])
            ->assertSessionHasErrors(['question' => 'Pertanyaan wajib diisi.']);

        $this->assertSame(0, Consultation::query()->count());
    }

    public function test_exhausted_quota_disables_form(): void
    {
        $client = User::factory()->client()->create();
        Consultation::factory()->quick()->forClient($client)->count(5)->create();

        $this->actingAs($client)->get(self::URL)
            ->assertOk()
            ->assertSee('Kuota Tanya Singkat Anda habis')
            ->assertSee('Sisa kuota: 0 dari 5')
            ->assertSee('disabled', false);

        $this->actingAs($client)->post(self::URL, ['topic' => 'cost', 'question' => self::QUESTION])
            ->assertSessionHasErrors('question');
        $this->assertSame(5, Consultation::query()->count());
    }

    public function test_guest_redirected_to_login(): void
    {
        $this->get(self::URL)->assertRedirect(route('login'));
        $this->post(self::URL, ['topic' => 'cost', 'question' => self::QUESTION])->assertRedirect(route('login'));
    }

    public function test_architect_and_admin_get_403(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create()->user;
        $admin = User::factory()->admin()->create();

        $this->actingAs($architect)->get(self::URL)->assertForbidden();
        $this->actingAs($admin)->get(self::URL)->assertForbidden();
        $this->actingAs($architect)->post(self::URL, ['topic' => 'cost', 'question' => self::QUESTION])->assertForbidden();
    }
}
