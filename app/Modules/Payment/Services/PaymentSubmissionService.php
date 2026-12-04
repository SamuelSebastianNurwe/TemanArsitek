<?php

namespace App\Modules\Payment\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Events\PaymentSubmitted;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Support\Payable;
use App\Modules\Payment\Support\ProofStorage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Klien mengunggah bukti DP atau pelunasan. Berkas disimpan sebelum transaksi dan dihapus bila transaksi gagal.
 */
class PaymentSubmissionService
{
    private const ORIGINAL_NAME_MAX = 255;

    public function __construct(
        private readonly PayableResolver $resolver,
        private readonly ProofStorage $proofs,
    ) {}

    /**
     * @throws AuthorizationException bila tagihan bukan milik klien
     */
    public function ensureOwnedBy(User $client, Payable $payable): void
    {
        if ($payable->clientId !== $client->id) {
            throw new AuthorizationException('Anda tidak memiliki akses ke fitur ini.');
        }
    }

    /**
     * @param  array{sender_bank: string, sender_account_name: string, transferred_on: string}  $data
     *
     * @throws AuthorizationException bila tagihan bukan milik klien
     * @throws ValidationException key `status` bila tagihan tidak bisa dibayar saat ini
     */
    public function submit(User $client, Payable $payable, array $data, UploadedFile $proof): Payment
    {
        $this->ensureOwnedBy($client, $payable);
        $path = $this->proofs->store($proof);

        $committed = false;

        try {
            return DB::transaction(function () use ($client, $payable, $data, $proof, $path, &$committed) {
                $payment = $this->record($client, $payable, $data, $proof, $path);
                $committed = true;

                return $payment;
            });
        } catch (Throwable $failure) {
            if (! $committed) {
                $this->proofs->delete($path);
            }

            throw $failure;
        }
    }

    /**
     * @param  array{sender_bank: string, sender_account_name: string, transferred_on: string}  $data
     */
    private function record(User $client, Payable $payable, array $data, UploadedFile $proof, string $path): Payment
    {
        User::query()->lockForUpdate()->findOrFail($client->id);
        $current = $this->resolver->forSource($payable->type, $payable->id);
        $this->assertPayable($current);

        $payment = new Payment;
        $payment->forceFill([
            ...$this->sourceColumns($current),
            'client_id' => $current->clientId,
            'architect_id' => $current->architectId,
            'stage' => $current->dueStage,
            'amount' => $current->amountDue(),
            'status' => PaymentStatus::Submitted,
            'sender_bank' => $data['sender_bank'],
            'sender_account_name' => $data['sender_account_name'],
            'transferred_on' => $data['transferred_on'],
            'proof_path' => $path,
            'proof_original_name' => Str::limit($proof->getClientOriginalName(), self::ORIGINAL_NAME_MAX, ''),
            'proof_mime' => $proof->getMimeType(),
        ])->save();

        event(new PaymentSubmitted($payment));

        return $payment;
    }

    /**
     * @throws ValidationException key `status`
     */
    private function assertPayable(Payable $current): void
    {
        if ($current->onHold) {
            throw ValidationException::withMessages(['status' => 'Pesanan sedang dalam sengketa. Pembayaran ditunda sampai admin memutuskan.']);
        }

        if ($current->dueStage === null) {
            throw ValidationException::withMessages(['status' => 'Tidak ada tagihan yang perlu dibayar untuk transaksi ini.']);
        }

        $pending = Payment::query()
            ->forSource($current->type, $current->id)
            ->stage($current->dueStage)
            ->withStatus(PaymentStatus::Submitted)
            ->exists();

        if ($pending) {
            throw ValidationException::withMessages(['status' => 'Bukti pembayaran sebelumnya masih diverifikasi admin.']);
        }
    }

    /**
     * @return array<string, int|null>
     */
    private function sourceColumns(Payable $payable): array
    {
        return [
            'booking_id' => $payable->type === PayableType::Booking ? $payable->id : null,
            'consultation_id' => $payable->type === PayableType::Consultation ? $payable->id : null,
        ];
    }
}
