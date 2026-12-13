<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Consultation\Enums\AttachmentType;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Models\ConsultationMessage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/consultation/consultations';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('teman_arsitek.consultation.attachment_disk'));
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('teman_arsitek.consultation.attachment_disk'));
    }

    private function url(Consultation $consultation, string $suffix = ''): string
    {
        return '/konsultasi/'.$consultation->id.$suffix;
    }

    private function architectUser(Consultation $consultation): User
    {
        return $consultation->architectProfile->user;
    }

    private function image(string $name, int $kilobytes = 10): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kilobytes, str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg');
    }

    private function video(string $name = 'rumah.mp4', int $kilobytes = 1024): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kilobytes, 'video/mp4');
    }

    private function document(string $name, int $kilobytes = 120): UploadedFile
    {
        $mime = match (pathinfo($name, PATHINFO_EXTENSION)) {
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            default => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        };

        return UploadedFile::fake()->create($name, $kilobytes, $mime);
    }

    private function asApiUser(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    public function test_client_sends_image_with_caption_and_it_renders_in_bubble(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->actingAs($consultation->client)
            ->post($this->url($consultation, '/pesan'), [
                'body' => 'Ini foto dapur saya.',
                'attachment' => $this->image('dapur.jpg'),
            ])
            ->assertRedirect(route('consultation.show', $consultation).'#pesan-terakhir')
            ->assertSessionHasNoErrors();

        $message = $consultation->messages()->sole();
        $this->assertSame('Ini foto dapur saya.', $message->body);
        $this->assertSame(AttachmentType::Image, $message->attachment_type);
        $this->assertSame('dapur.jpg', $message->attachment_name);
        $this->assertStringStartsWith('consultation-attachments/'.$consultation->id.'/', $message->attachment_path);
        $this->disk()->assertExists($message->attachment_path);

        $attachmentUrl = route('consultation.messages.attachment', [$consultation->id, $message->id]);
        $this->actingAs($this->architectUser($consultation))->get($this->url($consultation))
            ->assertOk()
            ->assertSee('<img class="chat-media__item" src="'.$attachmentUrl.'"', false)
            ->assertSee('Ini foto dapur saya.')
            ->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_architect_sends_video_without_text(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->actingAs($this->architectUser($consultation))
            ->post($this->url($consultation, '/pesan'), ['attachment' => $this->video()])
            ->assertSessionHasNoErrors();

        $message = $consultation->messages()->sole();
        $this->assertSame('', $message->body);
        $this->assertSame(AttachmentType::Video, $message->attachment_type);
        $this->disk()->assertExists($message->attachment_path);

        $this->actingAs($consultation->client)->get($this->url($consultation))
            ->assertOk()
            ->assertSee('<video class="chat-media__item"', false)
            ->assertSee('Video · 1 MB');
    }

    public function test_participants_can_open_attachment_but_outsiders_cannot(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $this->actingAs($consultation->client)
            ->post($this->url($consultation, '/pesan'), ['attachment' => $this->image('denah.png')]);
        $message = $consultation->messages()->sole();
        $path = $this->url($consultation, '/pesan/'.$message->id.'/lampiran');

        $this->actingAs($consultation->client)->get($path)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->architectUser($consultation))->get($path)->assertOk();

        $otherClient = User::factory()->client()->create();
        $otherArchitect = ArchitectProfile::factory()->verified()->create()->user;
        $admin = User::factory()->admin()->create();
        foreach ([$otherClient, $otherArchitect] as $outsider) {
            $this->actingAs($outsider)->get($path)->assertForbidden();
        }
        $this->actingAs($admin)->get($path)->assertForbidden();

        Auth::logout();
        $this->get($path)->assertRedirect(route('login'));
    }

    public function test_attachment_of_another_consultation_or_text_message_returns_404(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $other = Consultation::factory()->active()->create(['client_id' => $consultation->client_id]);
        $this->actingAs($consultation->client)
            ->post($this->url($other, '/pesan'), ['attachment' => $this->image('a.jpg')]);
        $foreign = $other->messages()->sole();
        $this->actingAs($consultation->client)->post($this->url($consultation, '/pesan'), ['body' => 'Teks saja tanpa lampiran.']);
        $textOnly = $consultation->messages()->sole();

        $this->actingAs($consultation->client)->get($this->url($consultation, '/pesan/'.$foreign->id.'/lampiran'))->assertNotFound();
        $this->actingAs($consultation->client)->get($this->url($consultation, '/pesan/'.$textOnly->id.'/lampiran'))->assertNotFound();
    }

    public function test_client_sends_pdf_and_it_renders_as_file_card_opening_inline(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->actingAs($consultation->client)
            ->post($this->url($consultation, '/pesan'), ['body' => '', 'attachment' => $this->document('Denah Lantai 1.pdf')])
            ->assertSessionHasNoErrors();

        $message = $consultation->messages()->sole();
        $this->assertSame(AttachmentType::Document, $message->attachment_type);
        $this->assertSame('PDF', $message->attachmentExtensionLabel());
        $this->assertTrue($message->attachmentOpensInline());
        $this->disk()->assertExists($message->attachment_path);

        $url = route('consultation.messages.attachment', [$consultation->id, $message->id]);
        $this->actingAs($this->architectUser($consultation))->get($this->url($consultation))
            ->assertOk()
            ->assertSee('class="chat-file"', false)
            ->assertSee('href="'.$url.'"', false)
            ->assertSee('Denah Lantai 1.pdf')
            ->assertSee('Dokumen PDF · 120 KB')
            ->assertSeeText('Buka');
        $response = $this->actingAs($this->architectUser($consultation))->get($url)->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Denah Lantai 1.pdf', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_architect_sends_docx_and_it_downloads_with_original_name(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $architect = $this->architectUser($consultation);

        $this->actingAs($architect)
            ->postJson($this->url($consultation, '/pesan'), ['body' => 'RAB terlampir.', 'attachment' => $this->document('RAB Rumah Tumbuh.docx')])
            ->assertCreated()
            ->assertJsonPath('attachment.type', 'document')
            ->assertJsonPath('attachment.extension', 'DOCX')
            ->assertJsonPath('attachment.opens_inline', false)
            ->assertJsonPath('attachment.name', 'RAB Rumah Tumbuh.docx');

        $message = $consultation->messages()->sole();
        $url = route('consultation.messages.attachment', [$consultation->id, $message->id]);
        $this->actingAs($consultation->client)->get($this->url($consultation))
            ->assertSee('download', false)
            ->assertSeeText('Unduh');
        $response = $this->actingAs($consultation->client)->get($url)->assertOk();
        $this->assertStringStartsWith('attachment;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('RAB Rumah Tumbuh.docx', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        $this->actingAs(User::factory()->client()->create())->get($url)->assertForbidden();
        $this->actingAs($consultation->client)->getJson(route('consultation.widget.index'))
            ->assertJsonPath('data.0.last_message.preview', 'RAB terlampir.');
    }

    public function test_legacy_doc_is_accepted_and_widget_preview_names_document(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->actingAs($consultation->client)
            ->postJson($this->url($consultation, '/pesan'), ['attachment' => $this->document('spesifikasi.doc')])
            ->assertCreated()
            ->assertJsonPath('attachment.extension', 'DOC');

        $this->actingAs($this->architectUser($consultation))->getJson(route('consultation.widget.index'))
            ->assertJsonPath('data.0.last_message.preview', 'Mengirim dokumen');
    }

    public function test_invalid_type_and_oversized_files_are_rejected(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $imageMaxKb = config('teman_arsitek.consultation.attachment_image_max_kb');
        $videoMaxKb = config('teman_arsitek.consultation.attachment_video_max_kb');
        $send = fn (UploadedFile $file) => $this->actingAs($consultation->client)
            ->post($this->url($consultation, '/pesan'), ['body' => 'Lampiran', 'attachment' => $file]);

        $send(UploadedFile::fake()->create('arsip.zip', 100, 'application/zip'))
            ->assertSessionHasErrors(['attachment' => 'Lampiran harus gambar (JPG, PNG), video (MP4, WEBM, MOV), atau dokumen (PDF, DOC, DOCX).']);
        $send(UploadedFile::fake()->create('program.exe', 100, 'application/x-msdownload'))
            ->assertSessionHasErrors('attachment');
        $send($this->document('besar.pdf', config('teman_arsitek.consultation.attachment_document_max_kb') + 1))
            ->assertSessionHasErrors(['attachment' => 'Dokumen maksimal 10 MB.']);
        $send($this->image('besar.jpg', $imageMaxKb + 1))
            ->assertSessionHasErrors(['attachment' => 'Gambar maksimal 5 MB.']);
        $send($this->video('besar.mp4', $videoMaxKb + 1))
            ->assertSessionHasErrors(['attachment' => 'Video maksimal 20 MB.']);

        $this->assertSame(0, $consultation->messages()->count());
        $this->assertSame([], $this->disk()->allFiles());
    }

    public function test_image_up_to_limit_and_empty_message_without_attachment(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $imageMaxKb = config('teman_arsitek.consultation.attachment_image_max_kb');

        $this->actingAs($consultation->client)
            ->post($this->url($consultation, '/pesan'), ['attachment' => $this->image('pas.jpg', $imageMaxKb)])
            ->assertSessionHasNoErrors();
        $this->actingAs($consultation->client)
            ->post($this->url($consultation, '/pesan'), ['body' => ''])
            ->assertSessionHasErrors(['body' => 'Pesan tidak boleh kosong.']);

        $this->assertSame(1, $consultation->messages()->count());
    }

    public function test_closed_consultation_rejects_attachment_and_leaves_no_file(): void
    {
        $consultation = Consultation::factory()->completed()->create();

        $this->actingAs($consultation->client)
            ->post($this->url($consultation, '/pesan'), ['attachment' => $this->image('a.jpg')])
            ->assertSessionHasErrors(['body' => 'Percakapan belum dibuka atau sudah ditutup.']);

        $this->assertSame(0, $consultation->messages()->count());
        $this->assertSame([], $this->disk()->allFiles());
    }

    public function test_polling_returns_attachment_metadata(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $this->actingAs($this->architectUser($consultation))
            ->post($this->url($consultation, '/pesan'), ['body' => 'Contoh video.', 'attachment' => $this->video()]);
        $message = $consultation->messages()->sole();

        $this->actingAs($consultation->client)->getJson($this->url($consultation, '/pesan?after=0'))
            ->assertOk()
            ->assertJsonPath('data.0.attachment.type', 'video')
            ->assertJsonPath('data.0.attachment.name', 'rumah.mp4')
            ->assertJsonPath('data.0.attachment.size_label', '1 MB')
            ->assertJsonPath('data.0.attachment.url', route('consultation.messages.attachment', [$consultation->id, $message->id]));
    }

    public function test_api_send_and_download_attachment(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $base = self::API.'/'.$consultation->id.'/messages';

        $response = $this->asApiUser($consultation->client)
            ->post($base, ['attachment' => $this->image('fasad.png')], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('body', '')
            ->assertJsonPath('attachment.type', 'image');
        $id = $response->json('id');
        $this->assertSame(url($base.'/'.$id.'/attachment'), $response->json('attachment.url'));

        $this->asApiUser($this->architectUser($consultation))->get($base.'/'.$id.'/attachment')->assertOk();
        $this->asApiUser(User::factory()->client()->create())->getJson($base.'/'.$id.'/attachment')->assertForbidden();
        $this->asApiUser($consultation->client)
            ->post($base, ['attachment' => UploadedFile::fake()->create('x.exe', 10, 'application/octet-stream')], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachment');
    }

    public function test_api_attachment_requires_token(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $message = $consultation->appendMessage(MessageSenderRole::Client, $consultation->client_id, 'Teks');

        $this->getJson(self::API.'/'.$consultation->id.'/messages/'.$message->id.'/attachment')->assertUnauthorized();
    }

    public function test_deleting_consultation_removes_its_files(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $this->actingAs($consultation->client)
            ->post($this->url($consultation, '/pesan'), ['attachment' => $this->image('a.jpg')]);
        $this->assertCount(1, $this->disk()->allFiles());

        $consultation->delete();

        $this->assertSame([], $this->disk()->allFiles());
        $this->assertSame(0, ConsultationMessage::query()->count());
    }
}
