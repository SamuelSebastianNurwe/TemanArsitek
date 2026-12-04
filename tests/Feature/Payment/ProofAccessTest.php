<?php

namespace Tests\Feature\Payment;

use App\Modules\Auth\Models\User;
use App\Modules\Payment\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProofAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function storedPayment(): Payment
    {
        $payment = Payment::factory()->create();
        $payment->forceFill(['proof_path' => 'payment-proofs/abc123.jpg'])->save();
        Storage::disk('local')->put('payment-proofs/abc123.jpg', 'isi-gambar');

        return $payment;
    }

    private function url(Payment $payment): string
    {
        return '/pembayaran/bukti/'.$payment->id;
    }

    public function test_owner_and_admin_can_view_proof_inline(): void
    {
        $payment = $this->storedPayment();
        $admin = User::factory()->admin()->create();

        foreach ([$payment->client, $admin] as $viewer) {
            $response = $this->actingAs($viewer)->get($this->url($payment))
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');

            $this->assertStringStartsWith('inline', (string) $response->headers->get('Content-Disposition'));
            $this->assertStringContainsString('bukti-'.$payment->reference().'-down_payment.jpg', (string) $response->headers->get('Content-Disposition'));
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        }
    }

    public function test_architect_other_client_403(): void
    {
        $payment = $this->storedPayment();
        $architect = $payment->architectProfile->user;
        $other = User::factory()->client()->create();

        $this->actingAs($architect)->get($this->url($payment))->assertForbidden();
        $this->actingAs($other)->get($this->url($payment))->assertForbidden();
    }

    public function test_guest_redirected(): void
    {
        $payment = $this->storedPayment();

        $this->get($this->url($payment))->assertRedirect(route('login'));
    }

    public function test_missing_file_404(): void
    {
        $payment = Payment::factory()->create();

        $this->actingAs($payment->client)->get($this->url($payment))->assertNotFound();
    }

    public function test_unknown_payment_404(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get('/pembayaran/bukti/999999')->assertNotFound();
    }

    public function test_proof_not_reachable_via_public_storage_url(): void
    {
        $payment = $this->storedPayment();

        $status = $this->actingAs($payment->client)->get('/storage/'.$payment->proof_path)->getStatusCode();

        $this->assertContains($status, [403, 404], 'Bukti tidak boleh bisa dibuka lewat URL penyimpanan.');
    }
}
