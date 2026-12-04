<?php

namespace Tests\Feature\ProjectProgress;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProgressTest extends TestCase
{
    use RefreshDatabase;

    private User $architect;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->architect = ArchitectProfile::factory()->verified()->create()->user;
        $this->client = User::factory()->client()->create();
    }

    private function booking(string $state = 'inProgress'): Booking
    {
        return Booking::factory()->{$state}()
            ->forArchitect($this->architect->architectProfile)
            ->forClient($this->client)
            ->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Denah selesai',
            'description' => "Denah lantai 1 dan 2 sudah final.\nMenunggu masukan klien.",
            'percent' => 40,
        ], $overrides);
    }

    private function jpg(string $name = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 10, 'image/jpeg');
    }

    private function url(Booking $booking): string
    {
        return '/pesanan/'.$booking->id.'/progres';
    }

    public function test_architect_posts_progress_with_attachments(): void
    {
        $booking = $this->booking();

        $this->actingAs($this->architect)
            ->post($this->url($booking), $this->payload(['attachments' => [$this->jpg('a.jpg'), $this->jpg('b.jpg')]]))
            ->assertRedirect(route('booking.show', $booking).'#progres')
            ->assertSessionHas('status', 'Progres diperbarui.');

        $progress = ProjectProgress::query()->where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(40, $progress->percent);
        $this->assertSame($this->architect->id, $progress->author_id);
        $this->assertCount(2, $progress->attachments);
        foreach ($progress->attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment['path']);
            Storage::disk('public')->assertMissing($attachment['path']);
        }
        $this->assertSame('a.jpg', $progress->attachment(0)['name']);
    }

    public function test_percent_cannot_decrease(): void
    {
        $booking = $this->booking();
        ProjectProgress::factory()->create(['booking_id' => $booking->id, 'percent' => 60]);

        $this->actingAs($this->architect)
            ->from('/asal')
            ->post($this->url($booking), $this->payload(['percent' => 50, 'attachments' => [$this->jpg()]]))
            ->assertRedirect('/asal')
            ->assertSessionHasErrors(['percent' => 'Progres tidak boleh lebih kecil dari pembaruan sebelumnya (60%).']);

        $this->assertSame(1, ProjectProgress::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_percent_out_of_range_too_many_files_and_pdf_rejected(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->architect);

        $this->post($this->url($booking), $this->payload(['percent' => 101]))
            ->assertSessionHasErrors(['percent' => 'Progres 0–100%.']);
        $this->post($this->url($booking), $this->payload(['percent' => -1]))
            ->assertSessionHasErrors('percent');
        $this->post($this->url($booking), $this->payload(['attachments' => [$this->jpg('1.jpg'), $this->jpg('2.jpg'), $this->jpg('3.jpg'), $this->jpg('4.jpg')]]))
            ->assertSessionHasErrors(['attachments' => 'Maksimal 3 lampiran.']);
        $this->post($this->url($booking), $this->payload(['attachments' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]]))
            ->assertSessionHasErrors(['attachments.0' => 'Format lampiran harus JPG atau PNG.']);
        $this->post($this->url($booking), $this->payload(['attachments' => [UploadedFile::fake()->create('besar.jpg', 5121, 'image/jpeg')]]))
            ->assertSessionHasErrors(['attachments.0' => 'Ukuran lampiran maksimal 5 MB.']);
        $this->post($this->url($booking), $this->payload(['title' => '', 'description' => '']))
            ->assertSessionHasErrors(['title' => 'Judul pembaruan wajib diisi.', 'description' => 'Jelaskan pekerjaan yang sudah dilakukan.']);

        $this->assertSame(0, ProjectProgress::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonProgressStates(): array
    {
        return [
            'awaiting_down_payment' => ['awaitingDownPayment'],
            'awaiting_confirmation' => ['awaitingConfirmation'],
            'disputed' => ['disputed'],
            'completed' => ['completed'],
        ];
    }

    #[DataProvider('nonProgressStates')]
    public function test_only_in_progress_bookings_accept_updates(string $state): void
    {
        $booking = $this->booking($state);

        $this->actingAs($this->architect)
            ->post($this->url($booking), $this->payload(['attachments' => [$this->jpg()]]))
            ->assertSessionHasErrors(['status' => 'Progres hanya bisa diperbarui saat proyek sedang dikerjakan.']);

        $this->assertSame(0, ProjectProgress::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_client_sees_timeline_and_progress_bar_on_booking_page(): void
    {
        $booking = $this->booking();
        ProjectProgress::factory()->create([
            'booking_id' => $booking->id, 'author_id' => $this->architect->id,
            'title' => 'Denah selesai', 'description' => "Baris satu\nBaris dua", 'percent' => 40,
        ]);

        $this->actingAs($this->client)->get(route('booking.show', $booking))
            ->assertOk()
            ->assertSee('Progres Proyek')
            ->assertSee('Denah selesai')
            ->assertSee('40%')
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="40"', false)
            ->assertSee('Baris satu<br />', false)
            ->assertDontSee('Simpan Pembaruan');
    }

    public function test_architect_sees_form_and_empty_and_not_started_messages(): void
    {
        $started = $this->booking();
        $this->actingAs($this->architect)->get(route('booking.show', $started))
            ->assertSee('Belum ada pembaruan progres.')
            ->assertSee('Simpan Pembaruan');

        $waiting = $this->booking('awaitingDownPayment');
        $this->actingAs($this->architect)->get(route('booking.show', $waiting))
            ->assertSee('Progres dimulai setelah DP diverifikasi admin.')
            ->assertDontSee('Simpan Pembaruan');
    }

    public function test_attachment_download_for_participants_and_admin(): void
    {
        $booking = $this->booking();
        Storage::disk('local')->put('project-progress/abc.jpg', 'isi-gambar');
        $progress = ProjectProgress::factory()->create([
            'booking_id' => $booking->id,
            'attachments' => [['path' => 'project-progress/abc.jpg', 'name' => 'foto.jpg', 'mime' => 'image/jpeg', 'size' => 10]],
        ]);
        $admin = User::factory()->admin()->create();

        foreach ([$this->client, $this->architect, $admin] as $viewer) {
            $response = $this->actingAs($viewer)->get('/progres/lampiran/'.$progress->id.'/0')
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');

            $this->assertStringStartsWith('inline', (string) $response->headers->get('Content-Disposition'));
            $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        }
    }

    public function test_attachment_403_for_outsiders_and_404_for_bad_index(): void
    {
        $booking = $this->booking();
        Storage::disk('local')->put('project-progress/abc.jpg', 'isi-gambar');
        $progress = ProjectProgress::factory()->create([
            'booking_id' => $booking->id,
            'attachments' => [['path' => 'project-progress/abc.jpg', 'name' => 'foto.jpg', 'mime' => 'image/jpeg', 'size' => 10]],
        ]);
        $otherClient = User::factory()->client()->create();
        $otherArchitect = ArchitectProfile::factory()->verified()->create()->user;

        $this->actingAs($otherClient)->get('/progres/lampiran/'.$progress->id.'/0')->assertForbidden();
        $this->actingAs($otherArchitect)->get('/progres/lampiran/'.$progress->id.'/0')->assertForbidden();
        $this->actingAs($this->client)->get('/progres/lampiran/'.$progress->id.'/5')->assertNotFound();
        $this->actingAs($this->client)->get('/progres/lampiran/99999/0')->assertNotFound();
    }

    public function test_other_architect_and_client_cannot_post_403(): void
    {
        $booking = $this->booking();
        $otherArchitect = ArchitectProfile::factory()->verified()->create()->user;

        $this->actingAs($otherArchitect)->post($this->url($booking), $this->payload())->assertForbidden();
        $this->actingAs($this->client)->post($this->url($booking), $this->payload())->assertForbidden();
        $this->assertSame(0, ProjectProgress::query()->count());
    }

    public function test_guest_redirected(): void
    {
        $booking = $this->booking();

        $this->post($this->url($booking), $this->payload())->assertRedirect(route('login'));
        $this->get('/progres/lampiran/1/0')->assertRedirect(route('login'));
    }

    public function test_booking_page_has_no_n_plus_one(): void
    {
        $booking = $this->booking();
        ProjectProgress::factory()->count(4)->create(['booking_id' => $booking->id, 'author_id' => $this->architect->id]);

        Model::preventLazyLoading();

        try {
            $this->actingAs($this->client)->get(route('booking.show', $booking))->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
